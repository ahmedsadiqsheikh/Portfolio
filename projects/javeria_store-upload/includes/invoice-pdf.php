<?php
/**
 * Invoice PDF Generator (includes/invoice-pdf.php)
 * =================================================
 * A dependency-free, pure-PHP PDF builder used to produce a branded A4
 * invoice for an order. No external libraries — the PDF file format is
 * assembled directly (base-14 Helvetica fonts, WinAnsi encoding, uncompressed
 * content streams), so it works offline on any PHP 7+/8+ install.
 *
 * Public API:
 *   invoice_pdf_generate($order_row, $items_rows)  → PDF binary string
 *   invoice_invoice_number($order_id)              → 'ORD-000123'
 *   invoice_sign_token($order_id, $email)          → HMAC token for guest links
 *   invoice_verify_token($order_id, $email, $token)→ bool
 *
 * $order_row must contain: order_id, order_date, user_name, user_email,
 *   user_phone, user_address, city, state, zip_code, select_country,
 *   payment_method, status, total_amount
 * $items_rows: rows with product_name / product_price / product_quantity
 */

if (!defined('INVOICE_PDF_LOADED')) {
    define('INVOICE_PDF_LOADED', true);

    // The signing secret now lives in invoice_signing_key() (includes/helpers.php):
    // INVOICE_SIGNING_KEY env var, else the per-install config/invoice.key file.
    // Keeping it out of source stops attackers from forging invoice tokens for
    // orders they don't own. Keep the resolved value stable so already-sent
    // email links keep working.

    /**
     * Minimal PDF builder: A4 portrait, Helvetica / Helvetica-Bold, solid
     * fills, lines and single-line text with rough width estimation for
     * right-alignment. Everything is emitted as one content stream per page.
     */
    class MiniInvoicePdf
    {
        private $pageW = 595.28;   // A4 width  (pt)
        private $pageH = 841.89;   // A4 height (pt)
        private $pages = [];       // finished content streams
        private $cur   = '';       // current page content stream
        private $y     = 0;

        const MARGIN = 48;

        public function __construct()
        {
            $this->newPage();
        }

        /** Finalize the current page and start a fresh one. */
        public function newPage()
        {
            if ($this->cur !== '') {
                $this->pages[] = $this->cur;
            }
            $this->cur = '';
            $this->y = $this->pageH - self::MARGIN;
        }

        public function getY()
        {
            return $this->y;
        }

        public function setY($y)
        {
            $this->y = (float)$y;
        }

        /** Encode a UTF-8 string into a safe WinAnsi PDF literal. */
        private function esc($s)
        {
            $s = (string)$s;
            if ($s === '') {
                return '';
            }
            // Best-effort UTF-8 → Latin-1 (products are English; anything
            // unmappable — e.g. emoji — degrades to '?' instead of corrupting).
            $conv = function_exists('iconv')
                ? @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s)
                : $s;
            if ($conv === false) {
                $conv = preg_replace('/[^\x20-\x7E]/', '?', $s);
            }
            // Escape PDF specials and drop remaining control chars.
            $conv = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $conv);
            $out = '';
            $len = strlen($conv);
            for ($i = 0; $i < $len; $i++) {
                $o = ord($conv[$i]);
                if ($o < 32 || $o === 127) {
                    continue;
                }
                $out .= $conv[$i];
            }
            return $out;
        }

        /** Rough Helvetica advance width for a string (avg ~0.5em/char). */
        public function textWidth($str, $size)
        {
            $w = 0;
            $len = strlen((string)$str);
            for ($i = 0; $i < $len; $i++) {
                $c = $str[$i];
                if ($c === 'i' || $c === 'l' || $c === 't' || $c === 'f' || $c === 'I' || $c === '.') {
                    $w += 0.28;
                } elseif ($c === 'm' || $c === 'w' || $c === 'M' || $c === 'W' || $c === '@') {
                    $w += 0.9;
                } else {
                    $w += 0.55;
                }
            }
            return $w * $size;
        }

        /** Place a single line of text. $color = [r,g,b] 0..1. */
        public function text($str, $x, $y, $size = 10, $bold = false, $color = [0, 0, 0])
        {
            $font = $bold ? 'Helvetica-Bold' : 'Helvetica';
            $this->cur .= sprintf(
                "BT /%s %.2f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n",
                $font,
                $size,
                $color[0],
                $color[1],
                $color[2],
                $x,
                $y,
                $this->esc($str)
            );
        }

        /** Right-align a line so it ends exactly at $rightX. */
        public function textRight($str, $rightX, $y, $size = 10, $bold = false, $color = [0, 0, 0])
        {
            $this->text($str, $rightX - $this->textWidth($str, $size), $y, $size, $bold, $color);
        }

        /** Center a line between $leftX and $rightX. */
        public function textCenter($str, $leftX, $rightX, $y, $size = 10, $bold = false, $color = [0, 0, 0])
        {
            $w = $this->textWidth($str, $size);
            $this->text($str, $leftX + (($rightX - $leftX) - $w) / 2, $y, $size, $bold, $color);
        }

        public function line($x1, $y1, $x2, $y2, $width = 0.8, $color = [0, 0, 0])
        {
            $this->cur .= sprintf(
                "%.3f %.3f %.3f rg %.2f w %.2f %.2f m %.2f %.2f l S\n",
                $color[0],
                $color[1],
                $color[2],
                $width,
                $x1,
                $y1,
                $x2,
                $y2
            );
        }

        /** Filled rectangle. */
        public function rect($x, $y, $w, $h, $fill = [0, 0, 0])
        {
            $this->cur .= sprintf(
                "%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n",
                $fill[0],
                $fill[1],
                $fill[2],
                $x,
                $y,
                $w,
                $h
            );
        }

        /** Hollow (stroked) rectangle. */
        public function rectOutline($x, $y, $w, $h, $width = 0.8, $color = [0, 0, 0])
        {
            $this->cur .= sprintf(
                "%.3f %.3f %.3f rg %.2f w %.2f %.2f %.2f %.2f re S\n",
                $color[0],
                $color[1],
                $color[2],
                $width,
                $x,
                $y,
                $w,
                $h
            );
        }

        /** Assemble the complete PDF file bytes. */
        public function output()
        {
            if ($this->cur !== '') {
                $this->pages[] = $this->cur;
                $this->cur = '';
            }
            $n = count($this->pages);
            if ($n === 0) {
                $this->newPage();
                $n = 1;
            }

            // Object map:
            //   1 = Catalog, 2 = Pages,
            //   per page i: page obj (3 + 2i), content obj (4 + 2i)
            //   then F1 and F2 font objects.
            $pageObjBase = 3;
            $contentObjBase = 4;
            $font1Obj = 3 + $n * 2;
            $font2Obj = 4 + $n * 2;
            $total = $font2Obj;

            $objects = [];
            $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';

            $kids = [];
            for ($i = 0; $i < $n; $i++) {
                $kids[] = ($pageObjBase + $i * 2) . ' 0 R';
            }
            $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';

            for ($i = 0; $i < $n; $i++) {
                $pn = $pageObjBase + $i * 2;
                $cn = $contentObjBase + $i * 2;
                $objects[$pn] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                    . $this->pageW . ' ' . $this->pageH
                    . '] /Resources << /Font << /F1 ' . $font1Obj . ' 0 R /F2 ' . $font2Obj
                    . ' 0 R >> >> /Contents ' . $cn . ' 0 R >>';
                $content = $this->pages[$i];
                $objects[$cn] = '<< /Length ' . strlen($content) . ' >>' . "\nstream\n"
                    . $content . "\nendstream";
            }
            $objects[$font1Obj] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
            $objects[$font2Obj] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

            $pdf = "%PDF-1.4\n";
            $offsets = [];
            for ($i = 1; $i <= $total; $i++) {
                $offsets[$i] = strlen($pdf);
                $pdf .= $i . " 0 obj\n" . $objects[$i] . "\nendobj\n";
            }
            $xrefPos = strlen($pdf);
            $pdf .= "xref\n0 " . ($total + 1) . "\n";
            $pdf .= "0000000000 65535 f \n";
            for ($i = 1; $i <= $total; $i++) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
            }
            $pdf .= "trailer\n<< /Size " . ($total + 1) . " /Root 1 0 R >>\nstartxref\n"
                . $xrefPos . "\n%%EOF\n";
            return $pdf;
        }
    }

    // ── Invoice helpers ─────────────────────────────────────────

    function invoice_invoice_number($order_id)
    {
        return 'ORD-' . str_pad((int)$order_id, 6, '0', STR_PAD_LEFT);
    }

    function invoice_sign_token($order_id, $email)
    {
        return substr(hash_hmac(
            'sha256',
            (int)$order_id . '|' . strtolower(trim((string)$email)),
            invoice_signing_key()
        ), 0, 32);
    }

    function invoice_verify_token($order_id, $email, $token)
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        return hash_equals(invoice_sign_token($order_id, $email), $token);
    }

    /**
     * Build a branded A4 invoice for an order.
     *
     * @param array $order One orders-table row (see header docblock)
     * @param array $items order_items rows
     * @return string PDF bytes
     */
    function invoice_pdf_generate($order, $items)
    {
        $p = new MiniInvoicePdf();
        $M  = MiniInvoicePdf::MARGIN;
        $W  = 595.28 - 2 * $M;              // usable width
        $dark   = [0.10, 0.10, 0.10];       // #1a1a1a
        $accent = [0.83, 0.65, 0.45];       // #d4a574
        $gray   = [0.53, 0.53, 0.53];       // #888
        $lGray  = [0.91, 0.89, 0.86];       // zebra / hairline
        $white  = [1, 1, 1];

        // ── Header band ──
        $p->rect($M, 745, $W, 96, $dark);
        $p->text('JAVERIA', $M + 20, 808, 26, true, $accent);
        $p->text('C O S M E T I C S  &  J E W E L L E R Y', $M + 20, 786, 8, false, [0.62, 0.60, 0.56]);
        $p->text('INVOICE', 595.28 - $M - 20, 810, 26, true, $white);
        $p->textRight('INVOICE NO.  ' . invoice_invoice_number($order['order_id']), 595.28 - $M - 20, 776, 9, true, $accent);

        // ── Bill To / order meta ──
        $metaTop = 708;
        $p->text('BILL TO', $M, $metaTop, 10, true, $dark);
        $p->text('ORDER DETAILS', $M + 300, $metaTop, 10, true, $dark);
        $p->line($M, $metaTop - 8, 595.28 - $M, $metaTop - 8, 0.6, $lGray);

        $bill = [
            ['Customer', $order['user_name'] ?? ''],
            ['Email',    $order['user_email'] ?? ''],
            ['Phone',    $order['user_phone'] ?? ''],
            ['Address',  trim(($order['user_address'] ?? '') . ', ' . ($order['city'] ?? ''), " ,")],
            ['Region',   trim((($order['state'] ?? '') . ' ' . ($order['zip_code'] ?? '') . ' ' . ($order['select_country'] ?? '')), " ")],
        ];
        $y = $metaTop - 22;
        foreach ($bill as $row) {
            if ($row[1] === '') {
                continue;
            }
            $p->text($row[0], $M, $y, 7.5, true, $gray);
            $p->text($row[1], $M + 58, $y, 9.5, false, $dark);
            $y -= 15;
        }

        $meta = [
            ['Order ID',   invoice_invoice_number($order['order_id'])],
            ['Order Date', !empty($order['order_date']) ? date('d M Y', strtotime($order['order_date'])) : '—'],
            ['Status',     ucfirst($order['status'] ?? '')],
            ['Payment',    ucfirst($order['payment_method'] ?? '')],
        ];
        $my = $metaTop - 22;
        foreach ($meta as $row) {
            $p->text($row[0], $M + 300, $my, 7.5, true, $gray);
            $p->text($row[1], $M + 370, $my, 9.5, false, $dark);
            $my -= 15;
        }

        $p->setY(max($y, $my) - 26);

        // ── Items table ──
        $topY = $p->getY();
        $colX = [$M, $M + 34, $M + 330, $M + 400, $M + 455];  // # | item | qty | price | total
        $colW = [$W - 455, $W - 125, $W - 99, $W - 44, 44];    // approximate widths per col

        $drawHeader = function () use ($p, $M, $W, $colX, $colW, $dark, $white) {
            $p->rect($M, $p->getY() - 18, $W, 20, $dark);
            $p->text('#', $colX[0], $p->getY() - 12, 8, true, $white);
            $p->text('ITEM', $colX[1], $p->getY() - 12, 8, true, $white);
            $p->text('QTY', $colX[3] - 24, $p->getY() - 12, 8, true, $white);
            $p->textRight('PRICE', $colX[4] - 2, $p->getY() - 12, 8, true, $white);
            $p->textRight('TOTAL', $colX[4] + $colW[4] - 4, $p->getY() - 12, 8, true, $white);
        };
        $drawHeader();

        $y = $topY - 36;
        $subtotal = 0;
        $i = 0;
        $rowH = 18;
        foreach ($items as $item) {
            // Page-break: start a fresh page and repeat the header.
            if ($y < $M + 70) {
                $p->newPage();
                $topY = $p->getY();
                $drawHeader();
                $y = $topY - 36;
            }
            $i++;
            $name = $item['product_name'] ?? 'Item';
            $qty  = (int)($item['product_quantity'] ?? 1);
            $price = (float)($item['product_price'] ?? 0);
            $lineTotal = $price * $qty;
            $subtotal += $lineTotal;

            if ($i % 2 === 0) {
                $p->rect($M, $y - $rowH + 3, $W, $rowH, [0.975, 0.965, 0.95]);
            }
            $p->text((string)$i, $colX[0], $y - 4, 8.5, false, $gray);
            $p->text(mb_substr($name, 0, 42), $colX[1], $y - 4, 9, false, $dark);
            $p->text((string)$qty, $colX[3] - 20, $y - 4, 9, true, $dark);
            $p->textRight('Rs. ' . number_format($price), $colX[4] - 2, $y - 4, 9, false, $dark);
            $p->textRight('Rs. ' . number_format($lineTotal), $colX[4] + $colW[4] - 4, $y - 4, 9, true, $dark);
            $p->line($M, $y - $rowH, 595.28 - $M, $y - $rowH, 0.4, $lGray);
            $y -= $rowH;
        }

        // ── Totals ──
        if ($y < $M + 70) {
            $p->newPage();
            $y = $p->getY() - 20;
        }
        $totalAmount = (float)($order['total_amount'] ?? $subtotal);
        $discount = max(0, $subtotal - $totalAmount);

        $y -= 6;
        $labelRight = 595.28 - $M - 70;   // totals labels end here
        $valueRight = 595.28 - $M;        // totals values end here (right margin)
        $p->textRight('Subtotal', $labelRight, $y, 9.5, false, $dark);
        $p->textRight('Rs. ' . number_format($subtotal), $valueRight, $y, 9.5, false, $dark);
        $y -= 16;

        if ($discount > 0) {
            $p->textRight('Discount', $labelRight, $y, 9.5, false, [0.06, 0.72, 0.51]);
            $p->textRight('- Rs. ' . number_format($discount), $valueRight, $y, 9.5, false, [0.06, 0.72, 0.51]);
            $y -= 16;
        }

        $p->rect($M, $y - 22, $W, 26, $dark);
        $p->text('TOTAL', $M + 12, $y - 15, 11, true, $white);
        $p->textRight('Rs. ' . number_format($totalAmount), $valueRight, $y - 15, 12, true, $accent);

        // ── Footer ──
        $p->setY($y - 50);
        $p->line($M, $p->getY(), 595.28 - $M, $p->getY(), 0.6, $lGray);
        $p->text('Thank you for shopping with Javeria Store!', $M, $p->getY() - 18, 9, true, $accent);
        $p->text('Questions about this invoice? Contact us at info@javeria.com or visit our Contact page.', $M, $p->getY() - 30, 8, false, $gray);
        $p->text('This is a system-generated invoice. No signature required.', $M, $p->getY() - 41, 8, false, $gray);

        return $p->output();
    }
}
