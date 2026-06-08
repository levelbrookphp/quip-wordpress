<?php
/**
 * WordPress configuration — Quip on WordPress demo.
 * Uses the SQLite database integration drop-in (no MySQL needed).
 */

// ** SQLite database path (used by the db.php drop-in) ** //
define( 'DB_DIR',  dirname(__DIR__) . '/database' );
define( 'DB_FILE', 'quip.sqlite3' );

// Dummy MySQL constants — the SQLite drop-in replaces $wpdb entirely,
// but WP still defines these for plugins that check them.
define( 'DB_NAME',     'quip_wp' );
define( 'DB_USER',     'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST',     'localhost' );
define( 'DB_CHARSET',  'utf8' );
define( 'DB_COLLATE',  '' );

// Authentication keys/salts (generated; same across rebuilds for this demo).
define( 'AUTH_KEY',         'q7K!2mLpX9rZ#nQvY3wE5tJuH6bF8cA0' );
define( 'SECURE_AUTH_KEY',  'p4N@8sRoW1yD7fG3hM2kL5xV9cT6eB0u' );
define( 'LOGGED_IN_KEY',    'm3X#6nYpZ2wA8qE5rJ1kH9vB4cF7gL0t' );
define( 'NONCE_KEY',        'j9R!5yWoX3nM6pK2hE7bG1qF4vL8cA0u' );
define( 'AUTH_SALT',        'h5Z@2mLqX8nP3rY7wE4tJkB6vF9cA1u0' );
define( 'SECURE_AUTH_SALT', 'f8K!7xWoZ4mN2pR6yE3tJhG1vL5cB9u0' );
define( 'LOGGED_IN_SALT',   'c3N#8yPqX5mK2rZ6wE1tJvH9bF4gA7u0' );
define( 'NONCE_SALT',       'a1M@6xWoZ3nP8qR4yE5tJkB7vG2cF9u0' );

$table_prefix = 'wp_';

define( 'WP_DEBUG',          false );
define( 'WP_DEBUG_LOG',      false );
define( 'WP_DEBUG_DISPLAY',  false );
define( 'SCRIPT_DEBUG',      false );

// Behind kamal-proxy: TLS is terminated upstream and plain HTTP is forwarded to
// :80. Honor X-Forwarded-Proto so WordPress knows the request is HTTPS —
// otherwise its canonical redirect bounces http->https forever (redirect loop).
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' ) {
    $_SERVER['HTTPS'] = 'on';
}

// Site URL — runtime override via environment (set in entrypoint).
if ( getenv( 'WP_HOME' ) ) {
    define( 'WP_HOME',    getenv( 'WP_HOME' ) );
    define( 'WP_SITEURL', getenv( 'WP_HOME' ) );
} else {
    define( 'WP_HOME',    'http://127.0.0.1:8085' );
    define( 'WP_SITEURL', 'http://127.0.0.1:8085' );
}

// Filesystem method (direct — no FTP credentials needed in a container).
define( 'FS_METHOD', 'direct' );

// Disable the auto-update machinery in the container.
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );

// Cron: let the entrypoint/CLI handle scheduled events rather than HTTP cron.
define( 'DISABLE_WP_CRON', true );

// Absolute path to the WordPress directory.
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
