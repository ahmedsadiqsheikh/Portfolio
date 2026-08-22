<?php
/**
 * Payment Mode Configuration
 * ===========================
 * PAYMENTS_DEMO = false (default, production-safe)
 *   Checkout offers ONLY Cash on Delivery; any online payment request is
 *   rejected until a real payment gateway is integrated. Nobody can mark an
 *   order PAID for free.
 *
 * PAYMENTS_DEMO = true (opt-in, for DEMO / school projects ONLY)
 *   The online methods (Stripe / PayPal / JazzCash / EasyPaisa) are SIMULATED
 *   and auto-approve.
 *
 * Demo mode is now OPT-IN: set the PAYMENTS_DEMO env var on your host
 * (PAYMENTS_DEMO=true) to re-enable the simulated gateways, or edit the
 * default below.
 */
if (!defined('PAYMENTS_DEMO')) {
    $env_demo = getenv('PAYMENTS_DEMO');
    // Default false (COD-only). Demo is enabled only by an explicit true.
    define('PAYMENTS_DEMO', $env_demo !== false
        && in_array(strtolower(trim($env_demo)), ['1', 'true', 'yes', 'on'], true));
}
