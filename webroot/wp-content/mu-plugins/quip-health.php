<?php
/**
 * Plugin Name: Quip Health Check + Session Bootstrap (must-use)
 * Description: Serves GET /up → HTTP 200 "ok" for kamal-proxy health checks.
 *              Also starts PHP sessions early (before WP sends any headers) so
 *              the quip-board plugin can use $_SESSION for flash/errors across
 *              the POST→redirect→GET cycle.
 *              Loaded as a must-use (mu) plugin so it's always active.
 */

defined( 'ABSPATH' ) || exit;

// ── Health check: intercept /up before WP does anything ───────────────────────
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$path        = strtok( $request_uri, '?' );

if ( '/up' === rtrim( $path, '/' ) ) {
    http_response_code( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Cache-Control: no-store' );
    echo 'ok';
    exit;
}

// ── Session bootstrap: start session before headers are sent ──────────────────
// wp_settings.php is still being parsed at this point — headers not sent yet.
if ( ! session_id() ) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
