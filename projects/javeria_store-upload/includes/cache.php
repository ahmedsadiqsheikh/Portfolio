<?php
/**
 * Simple File-Based Cache System
 * Stores serialized data in /cache/ directory to reduce repeated DB queries.
 */

define('CACHE_DIR', __DIR__ . '/../cache');

/**
 * Ensure cache directory exists with proper permissions.
 */
function cache_init() {
    if (!is_dir(CACHE_DIR)) {
        mkdir(CACHE_DIR, 0755, true);
    }
}

/**
 * Store a value in the cache.
 *
 * @param string $key   Unique cache key (alphanumeric + hyphens)
 * @param mixed  $data  Any serializable data
 * @param int    $ttl   Time-to-live in seconds (default: 300 = 5 min)
 */
function cache_set($key, $data, $ttl = 300) {
    cache_init();
    $safe_key = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $key);
    $payload = [
        'expires_at' => time() + $ttl,
        'data'       => $data,
    ];
    file_put_contents(CACHE_DIR . '/' . $safe_key . '.cache', serialize($payload), LOCK_EX);
}

/**
 * Retrieve a value from the cache.
 *
 * @param  string $key     Cache key
 * @param  mixed  $default Fallback if missing/expired
 * @return mixed           Cached data or $default
 */
function cache_get($key, $default = null) {
    cache_init();
    $safe_key = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $key);
    $file = CACHE_DIR . '/' . $safe_key . '.cache';

    if (!file_exists($file)) {
        return $default;
    }

    $payload = @unserialize(file_get_contents($file));
    if ($payload === false || !isset($payload['expires_at']) || time() > $payload['expires_at']) {
        @unlink($file);
        return $default;
    }

    return $payload['data'];
}

/**
 * Delete a specific cache key.
 */
function cache_delete($key) {
    $safe_key = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $key);
    $file = CACHE_DIR . '/' . $safe_key . '.cache';
    if (file_exists($file)) {
        @unlink($file);
    }
}

/**
 * Flush entire cache directory.
 */
function cache_flush() {
    cache_init();
    $files = glob(CACHE_DIR . '/*.cache');
    foreach ($files as $f) {
        @unlink($f);
    }
}

/**
 * Wrapper: run a heavy DB query with caching.
 *
 * @param  resource $connect  mysqli connection
 * @param  string   $sql      SQL query
 * @param  string   $cache_key Unique identifier for this query
 * @param  int      $ttl      Cache TTL in seconds
 * @return array              Array of fetched associative rows
 */
function cached_query($connect, $sql, $cache_key, $ttl = 300, $params = []) {
    $cached = cache_get($cache_key);
    if ($cached !== null) {
        return $cached;
    }

    $result = !empty($params) ? prepared_query($sql, $params) : mysqli_query($connect, $sql);
    $rows = [];
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }

    cache_set($cache_key, $rows, $ttl);
    return $rows;
}

/**
 * Delete every cache entry whose key starts with the given prefix.
 *
 * @param string $prefix e.g. 'home_' or 'admin_'
 */
function cache_flush_prefix($prefix) {
    cache_init();
    $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $prefix);
    foreach (glob(CACHE_DIR . '/' . $safe . '*.cache') ?: [] as $f) {
        @unlink($f);
    }
}

/**
 * Invalidate storefront caches (homepage sections + nav cart counts).
 * Call after any product/order/review change that affects public pages.
 */
function invalidate_storefront_cache() {
    cache_flush_prefix('home_');
    cache_flush_prefix('nav_cart_');
    cache_flush_prefix('nav_wishlist_');
}

/**
 * Invalidate admin statistics caches.
 * Call after any order/product/review change so admin dashboards stay fresh.
 */
function invalidate_admin_cache() {
    cache_flush_prefix('admin_');
}
