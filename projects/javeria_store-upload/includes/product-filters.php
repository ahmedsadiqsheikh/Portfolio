<?php
/**
 * Shared Product Filters (sidebar) for the shop pages.
 *
 * Server-side GET-parameter filtering: Price, Category (Shop All only),
 * Brand, Rating, Color, Size. Every value is bound as a prepared-statement
 * parameter — no user input is ever interpolated into SQL.
 *
 * Usage (shop/all.php, shop/cosmetics.php, shop/jewellery.php):
 *   1. include_once this file
 *   2. $filters = product_filters_where($allow_category);   // WHERE fragments + params
 *   3. merge $filters['where_list'] into the page's WHERE parts and
 *      $filters['params'] into the paginate params
 *   4. $options = product_filter_options($connect, $scope_where, $scope_params);
 *   5. echo render_product_filters($options, $allow_category);
 */

include_once __DIR__ . '/helpers.php';

/**
 * Normalize a GET array of attribute values into a clean string list.
 * Handles both `?brand=Gold` and `?brand[]=Gold&brand[]=Silver`.
 */
function filter_attr_list($raw) {
    if (!is_array($raw)) {
        $raw = [$raw];
    }
    $out = [];
    foreach ($raw as $v) {
        $v = trim((string)$v);
        if ($v !== '' && mb_strlen($v) <= 80) {
            $out[] = $v;
        }
    }
    return array_values(array_unique($out));
}

/**
 * Parse the active filter GET params into SQL WHERE conditions.
 *
 * @param bool $include_category Allow the Category filter (Shop All page only;
 *                               cosmetics/jewellery already fix the category).
 * @return array ['where_list' => string[], 'params' => array, 'active' => bool]
 */
function product_filters_where($include_category = false) {
    $where_list = [];
    $params = [];

    // ── Price — filter on the EFFECTIVE price (sale price when on sale) ──
    $eff = product_effective_price_sql();
    $min_price = (isset($_GET['min_price']) && $_GET['min_price'] !== '') ? (float)$_GET['min_price'] : null;
    $max_price = (isset($_GET['max_price']) && $_GET['max_price'] !== '') ? (float)$_GET['max_price'] : null;
    if ($min_price !== null && $min_price >= 0) {
        $where_list[] = "($eff) >= ?";
        $params[] = $min_price;
    }
    if ($max_price !== null && $max_price >= 0) {
        $where_list[] = "($eff) <= ?";
        $params[] = $max_price;
    }

    // ── Category (Shop All only) ──
    if ($include_category) {
        $cats = array_values(array_intersect(filter_attr_list($_GET['cat'] ?? []), ['Jewellery', 'Cosmetics']));
        if (!empty($cats)) {
            $where_list[] = 'product_cat IN (' . implode(',', array_fill(0, count($cats), '?')) . ')';
            foreach ($cats as $c) {
                $params[] = $c;
            }
        }
    }

    // ── Brand / Color / Size ──
    foreach (['brand', 'color', 'size'] as $attr) {
        $vals = filter_attr_list($_GET[$attr] ?? []);
        if (!empty($vals)) {
            $where_list[] = "$attr IN (" . implode(',', array_fill(0, count($vals), '?')) . ")";
            foreach ($vals as $v) {
                $params[] = $v;
            }
        }
    }

    // ── Rating — average review rating (unrated products still qualify) ──
    $rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
    if ($rating >= 1 && $rating <= 5) {
        $where_list[] = "(product_id IN (SELECT product_id FROM reviews GROUP BY product_id HAVING AVG(rating) >= ?) OR NOT EXISTS (SELECT 1 FROM reviews r WHERE r.product_id = products.product_id))";
        $params[] = $rating;
    }

    return [
        'where_list' => $where_list,
        'params'     => $params,
        'active'     => !empty($where_list),
    ];
}

/**
 * Distinct filter options (brands, colors, sizes, categories, price range) for
 * a page scope. Options reflect the full catalog of that page (not the other
 * active filters), which is the standard shop UX.
 *
 * @param string $scope_where   e.g. "product_cat = ?" or '' for the whole catalog.
 * @param array  $scope_params  Bound params for $scope_where.
 */
function product_filter_options($connect, $scope_where = '', $scope_params = []) {
    ensure_product_attr_columns($connect);
    $base = $scope_where !== '' ? ' WHERE ' . $scope_where : '';

    $options = [
        'brands'      => [],
        'colors'      => [],
        'sizes'       => [],
        'categories'  => [],
        'price_min'   => 0,
        'price_max'   => 0,
    ];

    $distinct = function ($attr) use ($connect, $base, $scope_params) {
        $sql = "SELECT DISTINCT $attr FROM products"
            . ($base !== '' ? "$base AND" : ' WHERE')
            . " $attr IS NOT NULL AND $attr <> '' ORDER BY $attr";
        $res = prepared_query($sql, $scope_params);
        $out = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $out[] = $r[$attr];
            }
        }
        return $out;
    };

    $options['brands'] = $distinct('brand');
    $options['colors'] = $distinct('color');
    $options['sizes']  = $distinct('size');

    $cat_res = prepared_query("SELECT DISTINCT product_cat FROM products ORDER BY product_cat");
    if ($cat_res) {
        while ($c = mysqli_fetch_assoc($cat_res)) {
            $options['categories'][] = $c['product_cat'];
        }
    }

    $eff = product_effective_price_sql();
    $pr = mysqli_fetch_assoc(prepared_query("SELECT MIN($eff) AS mn, MAX($eff) AS mx FROM products" . $base, $scope_params));
    if ($pr) {
        $options['price_min'] = (float)($pr['mn'] ?? 0);
        $options['price_max'] = (float)($pr['mx'] ?? 0);
    }

    return $options;
}

/**
 * Render the filter sidebar form (auto-submits on change, preserves other GET
 * params like q/sort, resets the page number).
 *
 * @param array $options Output of product_filter_options().
 * @param bool  $show_category Show the Category section (Shop All only).
 */
function render_product_filters($options, $show_category = true) {
    $get = $_GET;

    $active = function ($name, $val) use ($get) {
        $vals = $get[$name] ?? [];
        if (!is_array($vals)) {
            $vals = [$vals];
        }
        return in_array($val, $vals, true) ? ' checked' : '';
    };

    $hiddens = '';
    foreach ($get as $k => $v) {
        if (in_array($k, ['min_price', 'max_price', 'cat', 'brand', 'color', 'size', 'rating', 'page'], true)) {
            continue;
        }
        if (is_array($v)) {
            foreach ($v as $vv) {
                $hiddens .= '<input type="hidden" name="' . h($k) . '[]" value="' . h($vv) . '">';
            }
        } else {
            $hiddens .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
        }
    }

    $min_v = isset($get['min_price']) ? h($get['min_price']) : '';
    $max_v = isset($get['max_price']) ? h($get['max_price']) : '';
    $rating_v = isset($get['rating']) ? (int)$get['rating'] : 0;
    $has_active = ($min_v !== '' || $max_v !== '' || $rating_v > 0
        || !empty(filter_attr_list($get['cat'] ?? []))
        || !empty(filter_attr_list($get['brand'] ?? []))
        || !empty(filter_attr_list($get['color'] ?? []))
        || !empty(filter_attr_list($get['size'] ?? [])));

    $html = '<style>
    .pf-layout{display:flex;gap:2rem;align-items:flex-start}
    .pf-sidebar{flex:0 0 250px;position:sticky;top:120px;max-height:calc(100vh - 140px);overflow-y:auto;background:#fff;border:1px solid var(--color-border,#e8e8e8);border-radius:14px;padding:1.3rem 1.2rem;box-shadow:var(--shadow-soft,0 2px 20px rgba(0,0,0,.06))}
    .pf-main{flex:1;min-width:0}
    .pf-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem}
    .pf-head h3{font-family:var(--font-display,\'Cormorant Garamond\',serif);font-size:1.15rem;font-weight:700;color:var(--color-primary,#1a1a1a);margin:0}
    .pf-clear{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--color-accent,#d4a574);text-decoration:none}
    .pf-clear:hover{color:#1a1a1a;text-decoration:underline}
    .pf-section{border-top:1px solid var(--color-border,#e8e8e8);padding:.9rem 0}
    .pf-section:first-of-type{border-top:none;padding-top:.2rem}
    .pf-section-title{font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:var(--color-text-light,#666);margin-bottom:.6rem;display:flex;align-items:center;justify-content:space-between}
    .pf-options{display:flex;flex-direction:column;gap:.42rem;max-height:190px;overflow-y:auto;padding-right:.2rem}
    .pf-option{display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.86rem;color:var(--color-text,#2c2c2c);transition:color .2s}
    .pf-option:hover{color:var(--color-accent,#d4a574)}
    .pf-option input{width:15px;height:15px;accent-color:#d4a574;cursor:pointer;flex-shrink:0}
    .pf-option .cnt{color:#b8b0a6;font-size:.72rem;margin-left:auto}
    .pf-price{display:flex;align-items:center;gap:.4rem}
    .pf-price-input{width:100%;padding:.5rem .6rem;border:1.5px solid var(--color-border,#e8e8e8);border-radius:8px;font-size:.84rem;font-family:var(--font-body,\'Lato\',sans-serif);outline:none;transition:border-color .2s;background:#fafafa}
    .pf-price-input:focus{border-color:#d4a574;background:#fff}
    .pf-price-sep{color:#b8b0a6;font-size:.8rem}
    .pf-rating{display:flex;flex-direction:column;gap:.4rem}
    .pf-rating-opt{display:flex;align-items:center;gap:.5rem;padding:.42rem .7rem;border:1.5px solid var(--color-border,#e8e8e8);border-radius:8px;cursor:pointer;font-size:.82rem;font-weight:600;background:#fafafa;transition:all .2s;font-family:var(--font-body,\'Lato\',sans-serif);color:var(--color-text,#2c2c2c)}
    .pf-rating-opt:hover{border-color:#d4a574}
    .pf-rating-opt input{display:none}
    .pf-rating-opt.pf-on{border-color:#d4a574;background:rgba(212,165,116,.1);color:#b8895a}
    .pf-rating-stars{color:#ffd700;font-size:.82rem;letter-spacing:1px}
    .pf-toggle{display:none;width:100%;margin-bottom:1.2rem;padding:.7rem 1rem;background:var(--color-primary,#1a1a1a);color:#fff;border:none;border-radius:8px;font-family:var(--font-body,\'Lato\',sans-serif);font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;cursor:pointer}
    .pf-toggle:hover{background:var(--color-accent,#d4a574)}
    .pf-noopts{font-size:.8rem;color:#b8b0a6;font-style:italic}
    @media(max-width:992px){
        .pf-layout{flex-direction:column;gap:1rem}
        .pf-sidebar{position:static;flex:none;width:100%;max-height:none;display:none}
        .pf-layout.pf-open .pf-sidebar{display:block}
        .pf-toggle{display:block}
    }
    </style>';

    $html .= '<div class="pf-toggle" id="pfToggleBtn" role="button" tabindex="0" aria-expanded="false">⚙ Filters</div>';
    $html .= '<div class="pf-layout" id="pfLayout">';
    $html .= '<aside class="pf-sidebar" aria-label="Product filters">';
    $html .= '<form method="GET" action="" class="pf-form" id="pfForm">' . $hiddens;

    $html .= '<div class="pf-head"><h3>Filters</h3>';
    if ($has_active) {
        $html .= '<a href="?" class="pf-clear">Clear All</a>';
    }
    $html .= '</div>';

    // ── Price ──
    $html .= '<div class="pf-section">';
    $html .= '<div class="pf-section-title">Price (Rs.)</div>';
    $html .= '<div class="pf-price">';
    $html .= '<input type="number" class="pf-price-input" name="min_price" min="0" step="any" placeholder="' . ($options['price_min'] > 0 ? (int)$options['price_min'] : 'Min') . '" value="' . $min_v . '" onchange="this.form.submit()">';
    $html .= '<span class="pf-price-sep">—</span>';
    $html .= '<input type="number" class="pf-price-input" name="max_price" min="0" step="any" placeholder="' . ($options['price_max'] > 0 ? (int)$options['price_max'] : 'Max') . '" value="' . $max_v . '" onchange="this.form.submit()">';
    $html .= '</div></div>';

    // ── Category ──
    if ($show_category && !empty($options['categories'])) {
        $html .= '<div class="pf-section"><div class="pf-section-title">Category</div><div class="pf-options">';
        foreach ($options['categories'] as $c) {
            $html .= '<label class="pf-option"><input type="checkbox" name="cat[]" value="' . h($c) . '"' . $active('cat', $c) . ' onchange="this.form.submit()"> ' . h($c) . '</label>';
        }
        $html .= '</div></div>';
    }

    // ── Brand ──
    $html .= '<div class="pf-section"><div class="pf-section-title">Brand</div><div class="pf-options">';
    if (!empty($options['brands'])) {
        foreach ($options['brands'] as $b) {
            $html .= '<label class="pf-option"><input type="checkbox" name="brand[]" value="' . h($b) . '"' . $active('brand', $b) . ' onchange="this.form.submit()"> ' . h($b) . '</label>';
        }
    } else {
        $html .= '<span class="pf-noopts">No brands yet</span>';
    }
    $html .= '</div></div>';

    // ── Rating ──
    $html .= '<div class="pf-section"><div class="pf-section-title">Rating</div><div class="pf-rating">';
    foreach ([4, 3, 2, 1] as $r) {
        $on = $rating_v === $r ? ' pf-on' : '';
        $stars = str_repeat('★', $r) . '<span style="color:#ddd">' . str_repeat('★', 5 - $r) . '</span>';
        $html .= '<label class="pf-rating-opt' . $on . '"><input type="radio" name="rating" value="' . $r . '"' . ($rating_v === $r ? ' checked' : '') . ' onchange="this.form.submit()"><span class="pf-rating-stars">' . $stars . '</span> &amp; up</label>';
    }
    if ($rating_v > 0) {
        $html .= '<label class="pf-rating-opt"><input type="radio" name="rating" value="0" onchange="this.form.submit()">Any rating</label>';
    }
    $html .= '</div></div>';

    // ── Color ──
    $html .= '<div class="pf-section"><div class="pf-section-title">Color</div><div class="pf-options">';
    if (!empty($options['colors'])) {
        foreach ($options['colors'] as $co) {
            $html .= '<label class="pf-option"><input type="checkbox" name="color[]" value="' . h($co) . '"' . $active('color', $co) . ' onchange="this.form.submit()"> ' . h($co) . '</label>';
        }
    } else {
        $html .= '<span class="pf-noopts">No colors yet</span>';
    }
    $html .= '</div></div>';

    // ── Size ──
    $html .= '<div class="pf-section"><div class="pf-section-title">Size</div><div class="pf-options">';
    if (!empty($options['sizes'])) {
        foreach ($options['sizes'] as $s) {
            $html .= '<label class="pf-option"><input type="checkbox" name="size[]" value="' . h($s) . '"' . $active('size', $s) . ' onchange="this.form.submit()"> ' . h($s) . '</label>';
        }
    } else {
        $html .= '<span class="pf-noopts">No sizes yet</span>';
    }
    $html .= '</div></div>';

    $html .= '</form></aside>';
    $html .= '<div class="pf-main">';

    $html .= '<script>
    (function(){
        var btn = document.getElementById("pfToggleBtn");
        if (!btn) return;
        function toggle(){
            var l = document.getElementById("pfLayout");
            if (!l) return;
            var open = l.classList.toggle("pf-open");
            btn.setAttribute("aria-expanded", open ? "true" : "false");
        }
        btn.addEventListener("click", toggle);
        btn.addEventListener("keydown", function(e){ if(e.key === "Enter" || e.key === " "){ e.preventDefault(); toggle(); } });
    })();
    </script>';

    return $html;
}

/**
 * Close the filter layout containers opened by render_product_filters().
 * Call after the page's product grid + pagination markup.
 */
function product_filters_end() {
    return '</div></div>';
}
