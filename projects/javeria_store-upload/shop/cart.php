    <?php
$root_path = "../";
$seo_title  = 'Shopping Cart - Javeria Store';
$seo_desc   = 'Review your items in the shopping cart at Javeria Store. Shop premium cosmetics and jewellery.';
$seo_type   = 'website';
$seo_schema = 'webpage';
$seo_robots = 'noindex, nofollow';
include "../includes/nav.php"; ?>

    <?php
    include_once __DIR__ . "/../includes/helpers.php";
    include "../config/connect.php";
    ensure_product_stock_column($connect);
    verify_csrf();

    $visitor = visitor_id();


    // UPDATE CART
    if (isset($_POST['update_cart'])) {

        // Load available stock per cart row so quantities can't exceed inventory
        $stock_map = [];
        $sm_q = prepared_query("
            SELECT c.cart_id, p.stock_quantity
            FROM add_to_cart c
            LEFT JOIN products p ON p.product_id = c.product_id
            WHERE c.ip_address=?
        ", [$visitor]);
        if ($sm_q) {
            while ($sm = mysqli_fetch_assoc($sm_q)) {
                $stock_map[(int)$sm['cart_id']] = $sm['stock_quantity'];
            }
        }

        foreach ($_POST['qty'] as $cart_id => $qty) {
            $esc_cart_id = (int)$cart_id;
            $esc_qty = (int)$qty;
            // Only update valid quantities (1-99); skip invalid rows
            if ($esc_cart_id <= 0 || !valid_int_range($esc_qty, 1, 99)) {
                continue;
            }
            // Clamp to available stock when tracked (NULL = unlimited)
            $avail = $stock_map[$esc_cart_id] ?? null;
            if ($avail !== null) {
                $avail = (int)$avail;
                if ($avail <= 0) {
                    continue; // out of stock — leave as-is, checkout will reject it
                }
                $esc_qty = min($esc_qty, $avail);
            }
            prepared_query("
        UPDATE add_to_cart
        SET product_quantity=?
        WHERE cart_id=?
        AND ip_address=?
        ", [$esc_qty, $esc_cart_id, $visitor]);
        }

        echo "<script>window.location='cart.php';</script>";
    }



    // DELETE ITEM
    if (isset($_POST['delete_item'])) {

        $cart_id = (int)($_POST['cart_id'] ?? 0);

        prepared_query("
    DELETE FROM add_to_cart
    WHERE cart_id=?
    AND ip_address=?
    ", [$cart_id, $visitor]);

        echo "<script>window.location='cart.php';</script>";
    }



    // FETCH CART (join product stock so the page can warn about low inventory)
    $result = prepared_query("
SELECT c.*, p.stock_quantity
FROM add_to_cart c
LEFT JOIN products p ON p.product_id = c.product_id
WHERE c.ip_address=?
", [$visitor]);

    ?>
    <style>
            :root {
                --primary: #1a1a1a;
                --accent: #d4a574;
                --white: #ffffff;
                --bg: #f8f6f2;
                --text: #2c2c2c;
                --text-light: #888;
                --border: #ede8e0;
                --shadow: 0 2px 20px rgba(0, 0, 0, 0.06);
                --font-display: 'Cormorant Garamond', serif;
                --font-body: 'Lato', sans-serif;
                --transition: all 0.3s ease;
            }

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: var(--font-body);
                background: var(--bg);
                color: var(--text);
                min-height: 100vh;
            }

            .cart-page {
                max-width: 1100px;
                margin: 0 auto;
                padding: 3rem 2rem 5rem;
            }

            /* Heading */
            .cart-heading {
                font-family: var(--font-display);
                font-size: 2.6rem;
                font-weight: 700;
                color: var(--primary);
                text-transform: uppercase;
                letter-spacing: 1px;
                margin-bottom: 2rem;
                width: fit-content;
                position: relative;
                padding-bottom: 0.7rem;
            }

            .cart-heading::before {
                content: '';
                position: absolute;
                bottom: 0;
                left: 0;
                width: 50%;
                height: 3px;
                background: var(--accent);
                border-radius: 2px;
            }

            /* Table */
            .cart-table-wrap {
                background: var(--white);
                border-radius: 16px;
                box-shadow: var(--shadow);
                overflow: hidden;
            }

            .cart-table {
                width: 100%;
                border-collapse: collapse;
            }

            .cart-table thead tr {
                background: var(--primary);
            }

            .cart-table thead th {
                padding: 1rem 1.2rem;
                font-size: 0.72rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: var(--white);
                text-align: left;
            }

            .cart-table thead th:nth-child(3),
            .cart-table thead th:nth-child(4),
            .cart-table thead th:nth-child(5),
            .cart-table thead th:nth-child(6) {
                text-align: center;
            }

            .cart-table tbody tr {
                border-bottom: 1px solid var(--border);
                transition: var(--transition);
            }

            .cart-table tbody tr:last-child {
                border-bottom: none;
            }

            .cart-table tbody tr:hover {
                background: #fdf9f5;
            }

            .cart-table td {
                padding: 1.1rem 1.2rem;
                vertical-align: middle;
            }

            .cart-table td:nth-child(3),
            .cart-table td:nth-child(4),
            .cart-table td:nth-child(5),
            .cart-table td:nth-child(6) {
                text-align: center;
            }

            /* Product image */
            .cart-img {
                width: 68px;
                height: 68px;
                object-fit: cover;
                border-radius: 10px;
                border: 1.5px solid var(--border);
                display: block;
            }

            /* Product name */
            .cart-name {
                font-size: 0.95rem;
                font-weight: 600;
                color: var(--primary);
            }

            /* Qty input */
            .cart-qty-input {
                width: 68px;
                padding: 0.5rem 0.6rem;
                border: 1.5px solid var(--border);
                border-radius: 8px;
                font-size: 0.9rem;
                font-family: var(--font-body);
                color: var(--primary);
                background: var(--bg);
                text-align: center;
                outline: none;
                transition: var(--transition);
            }

            .cart-qty-input:focus {
                border-color: var(--accent);
                background: var(--white);
                box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.12);
            }

            /* Price / Total text */
            .cart-price {
                font-size: 0.95rem;
                color: var(--text);
            }

            .cart-total {
                font-size: 0.95rem;
                font-weight: 700;
                color: var(--primary);
            }

            /* Delete button */
            .cart-delete-btn {
                background: none;
                border: 1.5px solid var(--border);
                border-radius: 8px;
                padding: 0.45rem 0.55rem;
                cursor: pointer;
                transition: var(--transition);
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .cart-delete-btn svg {
                width: 15px;
                height: 15px;
                stroke: #bbb;
                fill: none;
                stroke-width: 2;
                stroke-linecap: round;
                stroke-linejoin: round;
                transition: var(--transition);
            }

            .cart-delete-btn:hover {
                border-color: #e05555;
                background: rgba(224, 85, 85, 0.07);
            }

            .cart-delete-btn:hover svg {
                stroke: #e05555;
            }

            /* Grand total row */
            .cart-grand-row td {
                padding: 1.1rem 1.2rem;
                background: #fafaf8;
                border-top: 2px solid var(--border);
            }

            .cart-grand-label {
                font-family: var(--font-display);
                font-size: 1.1rem;
                font-weight: 700;
                color: var(--primary);
                text-transform: uppercase;
                letter-spacing: 0.5px;
                text-align: right;
            }

            .cart-grand-value {
                font-family: var(--font-display);
                font-size: 1.5rem;
                font-weight: 700;
                color: var(--accent);
                text-align: center;
            }

            /* Bottom action row */
            .cart-action-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 1.2rem 1.5rem;
                background: #fafaf8;
                border-top: 1px solid var(--border);
                gap: 1rem;
                flex-wrap: wrap;
            }

            .cart-links {
                display: flex;
                gap: 1rem;
                align-items: center;
                flex-wrap: wrap;
            }

            .cart-link {
                font-size: 0.85rem;
                font-weight: 600;
                color: var(--text-light);
                text-decoration: none;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                transition: var(--transition);
            }

            .cart-link:hover {
                color: var(--accent);
            }

            .cart-btn-group {
                display: flex;
                gap: 0.8rem;
            }

            .cart-update-btn {
                padding: 0.7rem 1.5rem;
                background: transparent;
                color: var(--primary);
                border: 1.5px solid var(--primary);
                border-radius: 8px;
                font-size: 0.78rem;
                font-weight: 700;
                font-family: var(--font-body);
                text-transform: uppercase;
                letter-spacing: 1px;
                cursor: pointer;
                transition: var(--transition);
            }

            .cart-update-btn:hover {
                background: var(--primary);
                color: var(--white);
            }

            .cart-checkout-btn {
                padding: 0.7rem 1.8rem;
                background: var(--primary);
                color: var(--white);
                border: 1.5px solid var(--primary);
                border-radius: 8px;
                font-size: 0.78rem;
                font-weight: 700;
                font-family: var(--font-body);
                text-transform: uppercase;
                letter-spacing: 1px;
                text-decoration: none;
                transition: var(--transition);
            }

            .cart-checkout-btn:hover {
                background: var(--accent);
                border-color: var(--accent);
                transform: translateY(-2px);
                box-shadow: 0 6px 18px rgba(212, 165, 116, 0.25);
            }

            @media (max-width: 640px) {
                .cart-page {
                    padding: 2rem 1rem 4rem;
                }

                .cart-heading {
                    font-size: 2rem;
                }

                .cart-table thead {
                    display: none;
                }

                /* ── Card-style rows with labels ── */
                .cart-table tbody tr:not(.cart-grand-row) {
                    display: grid;
                    grid-template-columns: auto 1fr auto;
                    grid-template-areas:
                        "img name del"
                        "img qty  price"
                        "img total total";
                    gap: 0.75rem 1rem;
                    align-items: center;
                    padding: 1rem;
                }

                .cart-table tbody tr:not(.cart-grand-row) td {
                    display: block;
                    padding: 0;
                    border: none;
                    text-align: left !important;
                }

                .cart-table tbody tr:not(.cart-grand-row) td:nth-child(1) { grid-area: img; }
                .cart-table tbody tr:not(.cart-grand-row) td:nth-child(2) { grid-area: name; }
                .cart-table tbody tr:not(.cart-grand-row) td:nth-child(3) { grid-area: qty; }
                .cart-table tbody tr:not(.cart-grand-row) td:nth-child(4) { grid-area: price; }
                .cart-table tbody tr:not(.cart-grand-row) td:nth-child(5) { grid-area: total; }
                .cart-table tbody tr:not(.cart-grand-row) td:nth-child(6) { grid-area: del; justify-self: end; }

                .cart-table td[data-label]::before {
                    content: attr(data-label);
                    display: block;
                    font-size: 0.62rem;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.6px;
                    color: var(--text-light);
                    margin-bottom: 0.3rem;
                }

                .cart-img {
                    width: 64px;
                    height: 64px;
                }

                .cart-qty-input {
                    width: 62px;
                }

                .cart-name {
                    font-size: 0.92rem;
                    line-height: 1.4;
                }

                /* Grand total row */
                .cart-grand-row {
                    display: grid;
                    grid-template-columns: 1fr auto;
                    align-items: center;
                    gap: 1rem;
                }

                .cart-grand-row td {
                    display: block;
                    padding: 1rem;
                    border: none;
                    text-align: left !important;
                }

                .cart-grand-row td:nth-child(3) {
                    display: none;
                }

                .cart-action-row {
                    flex-direction: column;
                    align-items: stretch;
                }

                .cart-btn-group {
                    justify-content: stretch;
                }

                .cart-update-btn,
                .cart-checkout-btn {
                    flex: 1;
                    text-align: center;
                }
            }
        </style>

        <div class="cart-page">

            <h1 class="cart-heading">Your Cart</h1>

            <form method="POST">
                <?= csrf_field(); ?>

                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <div class="cart-table-wrap">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                                <th>Delete</th>
                            </tr>
                        </thead>
                        <tbody>

                            <?php
                            $grand = 0;
                            while ($row = mysqli_fetch_assoc($result)):
                                $price = $row['product_price'];
                                $qty   = $row['product_quantity'];
                                $total = (int)$price * (int)$qty;
                                $grand += $total;
                            ?>

                                <tr>
                                    <td>
                                        <a href="product-detail.php?id=<?= (int)$row['product_id']; ?>" title="View <?= h($row['product_name']); ?>">
                                            <img class="cart-img" src="<?= product_image_url($row['product_image'], $row['product_name']); ?>" alt="<?= h($row['product_name']); ?>">
                                        </a>
                                    </td>
                                    <td>
                                        <a href="product-detail.php?id=<?= (int)$row['product_id']; ?>" class="cart-name" style="text-decoration:none;color:inherit"><?= h($row['product_name']); ?></a>
                                        <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>
                                    </td>
                                    <td data-label="Qty">
                                        <input class="cart-qty-input" type="number"
                                            name="qty[<?= h($row['cart_id']); ?>]"
                                            value="<?= h($qty); ?>"
                                            min="1">
                                    </td>
                                    <td data-label="Price">
                                        <span class="cart-price">Rs. <?= h(number_format($price)); ?></span>
                                    </td>
                                    <td data-label="Total">
                                        <span class="cart-total">Rs. <?= h(number_format($total)); ?></span>
                                    </td>
                                    <td>
                                        <button type="button" onclick="deleteCartItem('<?= h($row['cart_id']); ?>')" class="cart-delete-btn">
                                            <svg viewBox="0 0 24 24">
                                                <polyline points="3 6 5 6 21 6" />
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                                <path d="M10 11v6M14 11v6" />
                                                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                            <!-- Grand Total Row -->
                            <tr class="cart-grand-row">
                                <td colspan="4" class="cart-grand-label">Grand Total</td>
                                <td class="cart-grand-value">Rs. <?= number_format($grand); ?></td>
                                <td></td>
                            </tr>

                        </tbody>
                    </table>

                    <!-- Bottom Actions -->
                    <div class="cart-action-row">
                        <div class="cart-links">
                            <a href="../index.php" class="cart-link">← Continue Shopping</a>
                        </div>
                        <div class="cart-btn-group">
                            <button type="submit" name="update_cart" class="cart-update-btn">Update Cart</button>
                            <a href="buy-now.php" class="cart-checkout-btn">Checkout</a>
                        </div>
                    </div>

                </div>

                <?php else: ?>
                <!-- Empty cart state -->
                <div style="text-align:center;padding:4rem 2rem;background:var(--white);border-radius:16px;box-shadow:var(--shadow);color:var(--text-light)">
                    <i class="fas fa-shopping-bag" style="font-size:3.5rem;opacity:.35;margin-bottom:1rem;display:block"></i>
                    <h3 style="font-family:var(--font-display);font-size:1.5rem;color:var(--text);margin-bottom:.5rem">Your cart is empty</h3>
                    <p style="margin-bottom:1.5rem;font-size:.95rem">Looks like you haven't added anything yet. Explore our collection and find something you love.</p>
                    <a href="all.php" class="cart-checkout-btn" style="display:inline-block">Browse Products</a>
                </div>
                <?php endif; ?>

            </form>

        </div>

        <?php include "../includes/footer.php"; ?>

    <script>
        function deleteCartItem(cartId) {
            if (confirm('Are you sure you want to remove this item?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                var input1 = document.createElement('input');
                input1.type = 'hidden';
                input1.name = 'cart_id';
                input1.value = cartId;
                form.appendChild(input1);
                
                var input2 = document.createElement('input');
                input2.type = 'hidden';
                input2.name = 'delete_item';
                input2.value = '1';
                form.appendChild(input2);
                
                var input3 = document.createElement('input');
                input3.type = 'hidden';
                input3.name = 'csrf_token';
                input3.value = '<?= csrf_token(); ?>';
                form.appendChild(input3);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>

    </body>

    </html>