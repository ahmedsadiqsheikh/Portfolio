<?php
/**
 * Javeria Store — Branded Product Image Generator
 * ================================================
 * Serves a unique, clean, on-brand SVG "product card" for every product.
 * The image is derived from the product NAME, so each product gets its own
 * distinct look while staying consistent with the store's aesthetic:
 *   • Keyword-matched icon (lipstick, mascara, ring, necklace, …)
 *   • Per-product colour palette (cosmetics vs jewellery)
 *   • Product name set in the store's display font
 *
 * Usage: placeholder.php?name=Rose+Gold+Ring+Set&cat=jewellery
 *        (cat is optional; when missing it is derived from the name)
 */

header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');

$name = trim((string)($_GET['name'] ?? 'Product'));
$cat  = strtolower(trim((string)($_GET['cat'] ?? '')));
if ($name === '') {
    $name = 'Product';
}

// ── Colour helpers ────────────────────────────────────────────
function p_rgb($h) {
    $h = ltrim($h, '#');
    return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
}
function p_tint($h, $t) { // mix $h toward white by $t (0..1)
    $a = p_rgb($h);
    $r = (int)round($a[0] + (255 - $a[0]) * $t);
    $g = (int)round($a[1] + (255 - $a[1]) * $t);
    $b = (int)round($a[2] + (255 - $a[2]) * $t);
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

// ── Palettes ──────────────────────────────────────────────────
$cosmetics_pal = ['#e39aa6', '#e8a0b4', '#d9838f', '#e6b39b', '#cf8d9b', '#d9a06f', '#d98fa0'];
$jewellery_pal = ['#c8962e', '#d4a017', '#b08d57', '#c0a062', '#a9873f', '#b98f55', '#cdb27a'];

$is_jew = (strpos($cat, 'j') === 0);
$is_cos = (strpos($cat, 'cosm') !== false);
if (!$is_jew && !$is_cos) {
    $is_jew = (abs(crc32($name)) % 2) === 1;
    $is_cos = !$is_jew;
}

$pal    = $is_jew ? $jewellery_pal : $cosmetics_pal;
$accent = $pal[abs(crc32($name)) % count($pal)];

// ── Keyword-matched icon ──────────────────────────────────────
function p_icon($name, $is_jew) {
    $n = strtolower($name);
    if ($is_jew) {
        $rules = [
            [['ring'], '💍'],
            [['bracelet', 'bangle', 'cuff', 'anklet', 'chain'], '🔗'],
            [['pearl', 'choker', 'necklace', 'pendant'], '📿'],
            [['stud', 'earring', 'diamond', 'halo', 'crystal', 'emerald'], '💎'],
            [['crown'], '👑'],
            [['charm'], '🎀'],
            [['gold'], '💛'],
            [['silver'], '🤍'],
        ];
    } else {
        $rules = [
            [['lipstick', 'lip'], '💄'],
            [['mascara', 'lash'], '👁️'],
            [['foundation', 'bb cream', 'tint'], '🧴'],
            [['kajal', 'eyeliner', 'pencil', 'brow'], '✏️'],
            [['palette', 'eyeshadow'], '🎨'],
            [['powder', 'compact'], '✨'],
            [['cleanser', 'face wash', 'wash', 'foam'], '🧼'],
            [['cream', 'moistur'], '🧴'],
            [['serum', 'hydrat'], '💧'],
            [['blush', 'bronzer'], '🌸'],
            [['toner', 'rose'], '🌹'],
            [['highlighter', 'glow', 'drops'], '✨'],
        ];
    }
    foreach ($rules as $r) {
        foreach ($r[0] as $kw) {
            if (strpos($n, $kw) !== false) {
                return $r[1];
            }
        }
    }
    return $is_jew ? '💍' : '🌸';
}

// ── Wrap product name into ≤3 centred lines ───────────────────
function p_wrap($name, $max = 17) {
    $words = preg_split('/\s+/', trim($name));
    $lines = [];
    $cur   = '';
    foreach ($words as $w) {
        $len = function_exists('mb_strlen') ? mb_strlen($w) : strlen($w);
        if ($len > $max) {
            if ($cur !== '') { $lines[] = $cur; $cur = ''; }
            $lines[] = $w;
            continue;
        }
        $cand    = ($cur === '') ? $w : $cur . ' ' . $w;
        $candLen = function_exists('mb_strlen') ? mb_strlen($cand) : strlen($cand);
        if ($cur === '' || $candLen <= $max) {
            $cur = $cand;
        } else {
            $lines[] = $cur;
            $cur = $w;
        }
    }
    if ($cur !== '') {
        $lines[] = $cur;
    }
    if (count($lines) > 3) {
        $lines = array_slice($lines, 0, 3);
        $lines[2] = rtrim($lines[2]) . '…';
    }
    return $lines;
}

$icon   = p_icon($name, $is_jew);
$lines  = p_wrap($name);
$count  = count($lines);
$fs     = $count === 1 ? 42 : ($count === 2 ? 34 : 30);
$startY = 348 - ($count - 1) * 24;
$lh     = $count === 1 ? 0 : 46;

$tag  = $is_jew ? 'JEWELLERY' : ($is_cos ? 'COSMETICS' : strtoupper($cat));
$tag  = $tag !== '' ? $tag : 'PREMIUM';
$tagW = max(120, (function_exists('mb_strlen') ? mb_strlen($tag) : strlen($tag)) * 12 + 52);
$tagY = $startY + ($count - 1) * $lh + 48;

$e = function ($s) { return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8'); };
$eTag   = $e($tag);
$nameHtml = '';
foreach ($lines as $i => $line) {
    $y = $startY + $i * $lh;
    $nameHtml .= '<text x="300" y="' . $y . '" text-anchor="middle" font-family="\'Cormorant Garamond\',Georgia,serif" font-size="' . $fs . '" font-weight="600" fill="#2c2c2c" letter-spacing="0.5">' . $e($line) . '</text>' . "\n";
}
?>
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="<?= $e(p_tint($accent, 0.86)) ?>"/>
      <stop offset="1" stop-color="#faf7f2"/>
    </linearGradient>
    <radialGradient id="glow" cx="0.5" cy="0.5" r="0.5">
      <stop offset="0" stop-color="<?= $e($accent) ?>" stop-opacity="0.16"/>
      <stop offset="1" stop-color="<?= $e($accent) ?>" stop-opacity="0"/>
    </radialGradient>
  </defs>

  <!-- Background -->
  <rect width="600" height="600" fill="url(#bg)"/>

  <!-- Decorative glow -->
  <circle cx="510" cy="80" r="190" fill="url(#glow)"/>
  <circle cx="70" cy="545" r="150" fill="url(#glow)"/>

  <!-- Icon ring + chip -->
  <circle cx="300" cy="150" r="120" fill="none" stroke="<?= $e($accent) ?>" stroke-opacity="0.16" stroke-width="1.5"/>
  <rect x="238" y="88" width="124" height="124" rx="28" fill="<?= $e($accent) ?>" opacity="0.12"/>
  <text x="300" y="174" text-anchor="middle" font-size="62"
        font-family="'Segoe UI Emoji','Apple Color Emoji','Noto Color Emoji','Twemoji Mozilla',sans-serif"><?= $icon ?></text>

  <!-- Sparkles -->
  <text x="485" y="118" text-anchor="middle" font-size="22" fill="<?= $e($accent) ?>" opacity="0.55">✦</text>
  <text x="112" y="248" text-anchor="middle" font-size="16" fill="<?= $e($accent) ?>" opacity="0.4">✦</text>
  <text x="490" y="300" text-anchor="middle" font-size="13" fill="<?= $e($accent) ?>" opacity="0.35">✦</text>

  <!-- Product name -->
  <?= $nameHtml ?>

  <!-- Category tag -->
  <rect x="<?= 300 - $tagW / 2 ?>" y="<?= $tagY ?>" width="<?= $tagW ?>" height="36" rx="18" fill="<?= $e($accent) ?>" opacity="0.13"/>
  <text x="300" y="<?= $tagY + 24 ?>" text-anchor="middle" font-family="Lato,Arial,sans-serif" font-size="13" font-weight="700" letter-spacing="2" fill="<?= $e($accent) ?>"><?= $eTag ?></text>

  <!-- Accent rule + brand -->
  <line x1="222" y1="528" x2="378" y2="528" stroke="<?= $e($accent) ?>" stroke-opacity="0.35" stroke-width="2" stroke-linecap="round"/>
  <text x="300" y="566" text-anchor="middle" font-family="'Cormorant Garamond',Georgia,serif" font-style="italic" font-size="17" font-weight="600" letter-spacing="4" fill="#d4a574">JAVERIA</text>
  <text x="300" y="587" text-anchor="middle" font-family="Lato,Arial,sans-serif" font-size="10" letter-spacing="3" fill="#b3a99c">COSMETICS &amp; JEWELLERY</text>
</svg>
