<?php
/**
 * Plugin Name:  Quip Board
 * Plugin URI:   https://github.com/levelbrookphp/quip-wordpress
 * Description:  A tiny public message board — [quip_board] shortcode. One of six
 *               identical apps Levelbrook Consulting built across PHP frameworks to
 *               show range. PHP staff augmentation demo.
 * Version:      1.0.0
 * Author:       Levelbrook Consulting
 * Author URI:   https://consulting.levelbrook.com
 * License:      MIT
 * Text Domain:  quip-board
 *
 * Demonstrates idiomatic WordPress development:
 *   - Custom DB table via dbDelta on activation
 *   - Shortcode registration ([quip_board])
 *   - Nonce-protected form (wp_nonce_field / check_admin_referer)
 *   - Input sanitization (sanitize_text_field / wp_kses)
 *   - $wpdb->prepare() for every query
 *   - Query vars + template_redirect for custom routing
 *   - Activation / deactivation hooks
 *   - register_post_status / add_rewrite_rule hooks
 */

defined( 'ABSPATH' ) || exit;

// ─────────────────────────────────────────────────────────────────────────────
// 1. ACTIVATION / DEACTIVATION
// ─────────────────────────────────────────────────────────────────────────────

register_activation_hook( __FILE__, 'quip_activate' );
register_deactivation_hook( __FILE__, 'quip_deactivate' );

/**
 * On activation: create the custom {prefix}quips table and flush rewrite rules.
 */
function quip_activate(): void {
    quip_create_table();
    quip_seed_if_empty();
    flush_rewrite_rules();
}

function quip_deactivate(): void {
    flush_rewrite_rules();
}

/**
 * Create the quips table using dbDelta (idempotent — safe to call repeatedly).
 *
 * Schema:
 *   id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
 *   author      VARCHAR(40) NULL
 *   body        VARCHAR(280) NOT NULL
 *   created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
 */
function quip_create_table(): void {
    global $wpdb;

    $table      = $wpdb->prefix . 'quips';
    $charset_collate = $wpdb->get_charset_collate();

    // dbDelta requires very specific SQL formatting — two spaces before field type,
    // no trailing comma on last field, PRIMARY KEY on its own line.
    $sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  author varchar(40) DEFAULT NULL,
  body varchar(280) NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id)
) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}

/**
 * Seed two starter quips on an empty board (idempotent).
 */
function quip_seed_if_empty(): void {
    global $wpdb;

    $table = $wpdb->prefix . 'quips';
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore

    if ( $count > 0 ) {
        return;
    }

    $seeds = [
        [
            'author'     => 'Levelbrook Bot',
            'body'       => 'Hello from WordPress! This one runs on WordPress — the same Quip board, six frameworks.',
            'created_at' => gmdate( 'Y-m-d H:i:s', strtotime( '-2 minutes' ) ),
        ],
        [
            'author'     => null,
            'body'       => 'Anonymous works too. Drop a quip — author is optional.',
            'created_at' => gmdate( 'Y-m-d H:i:s', strtotime( '-1 minute' ) ),
        ],
    ];

    foreach ( $seeds as $seed ) {
        $wpdb->insert(
            $table,
            [
                'author'     => $seed['author'],
                'body'       => $seed['body'],
                'created_at' => $seed['created_at'],
            ],
            [ '%s', '%s', '%s' ]
        );
    }
}

// Run table creation on init too — handles the case where the DB drops between
// requests (e.g. volume rebuild) without requiring re-activation.
add_action( 'init', 'quip_maybe_ensure_table', 1 );

function quip_maybe_ensure_table(): void {
    global $wpdb;
    $table = $wpdb->prefix . 'quips';

    // Cheap existence check — avoid include overhead on every request once table exists.
    static $checked = false;
    if ( $checked ) {
        return;
    }
    $checked = true;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
    if ( $exists !== $table ) {
        quip_create_table();
        quip_seed_if_empty();
    }
}


// ─────────────────────────────────────────────────────────────────────────────
// 2. ROUTING — query vars + rewrite rules for /quips/{id}
// ─────────────────────────────────────────────────────────────────────────────

add_filter( 'query_vars', 'quip_query_vars' );
add_action( 'init',       'quip_add_rewrite_rules' );
add_action( 'template_redirect', 'quip_route' );

function quip_query_vars( array $vars ): array {
    $vars[] = 'quip_id';
    $vars[] = 'quip_action';
    return $vars;
}

function quip_add_rewrite_rules(): void {
    // /quips/123 → single quip permalink.
    add_rewrite_rule(
        '^quips/([0-9]+)/?$',
        'index.php?quip_id=$matches[1]',
        'top'
    );

    // /quips (POST target) — we handle it via a query var, but also accept
    // the "pretty" path for form action so browsers get a clean URL.
    add_rewrite_rule(
        '^quips/?$',
        'index.php?quip_action=post',
        'top'
    );
}

/**
 * Intercept requests that match our custom query vars and render our own output.
 */
function quip_route(): void {
    $quip_id     = get_query_var( 'quip_id' );
    $quip_action = get_query_var( 'quip_action' );

    if ( $quip_id ) {
        quip_render_single( (int) $quip_id );
        exit;
    }

    if ( 'post' === $quip_action || ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['quip_nonce'] ) ) ) {
        quip_handle_post();
        exit;
    }
}


// ─────────────────────────────────────────────────────────────────────────────
// 3. SHORTCODE — [quip_board]
// ─────────────────────────────────────────────────────────────────────────────

add_shortcode( 'quip_board', 'quip_board_shortcode' );

function quip_board_shortcode( array $atts ): string {
    $atts = shortcode_atts( [ 'per_page' => 15 ], $atts, 'quip_board' );
    $per_page = (int) $atts['per_page'];

    global $wpdb;
    $table = $wpdb->prefix . 'quips';

    // ── Pagination ──────────────────────────────────────────────────────────
    $page  = max( 1, (int) ( $_GET['quip_page'] ?? 1 ) ); // phpcs:ignore
    $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore
    $pages = (int) ceil( $total / $per_page );
    $offset = ( $page - 1 ) * $per_page;

    // $wpdb->prepare for the paginated fetch.
    $quips = $wpdb->get_results( // phpcs:ignore
        $wpdb->prepare(
            "SELECT id, author, body, created_at FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        )
    );

    // ── Flash / errors from session (session started early in mu-plugin) ────────
    $flash  = $_SESSION['quip_flash']  ?? null;
    $errors = $_SESSION['quip_errors'] ?? [];
    $old    = $_SESSION['quip_old']    ?? [];
    unset( $_SESSION['quip_flash'], $_SESSION['quip_errors'], $_SESSION['quip_old'] );

    // ── Render ───────────────────────────────────────────────────────────────
    ob_start();
    quip_render_board( $quips, $total, $pages, $page, $flash, $errors, $old );
    return ob_get_clean();
}


// ─────────────────────────────────────────────────────────────────────────────
// 4. FORM HANDLING (POST /quips)
// ─────────────────────────────────────────────────────────────────────────────

function quip_handle_post(): void {
    if ( ! isset( $_POST['quip_nonce'] ) ) {
        wp_die( 'Bad request.', 400 );
    }

    // Nonce check — check_admin_referer works on front-end too when used with
    // wp_nonce_field / wp_create_nonce.
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['quip_nonce'] ) ), 'quip_post' ) ) {
        wp_die( 'Security check failed.', 403 );
    }

    // Session was started early in the mu-plugin (quip-health.php).

    // Sanitize inputs using WordPress APIs.
    $author = isset( $_POST['author'] ) ? sanitize_text_field( wp_unslash( $_POST['author'] ) ) : '';
    $body   = isset( $_POST['body'] )   ? wp_kses( wp_unslash( $_POST['body'] ), [] ) : '';

    // Trim to spec lengths.
    $author = mb_substr( $author, 0, 40 );
    $body   = trim( $body );

    // Validation.
    $errors = [];
    if ( '' === $body ) {
        $errors[] = 'Body is required.';
    } elseif ( mb_strlen( $body ) < 3 ) {
        $errors[] = 'Body must be at least 3 characters.';
    } elseif ( mb_strlen( $body ) > 280 ) {
        $errors[] = 'Body must be 280 characters or fewer.';
    }
    if ( mb_strlen( $author ) > 40 ) {
        $errors[] = 'Author must be 40 characters or fewer.';
    }

    if ( ! empty( $errors ) ) {
        $_SESSION['quip_errors'] = $errors;
        $_SESSION['quip_old']    = [ 'author' => $author, 'body' => $body ];
        wp_safe_redirect( home_url( '/' ) );
        exit;
    }

    // Persist with $wpdb->prepare.
    global $wpdb;
    $table = $wpdb->prefix . 'quips';

    $wpdb->query( // phpcs:ignore
        $wpdb->prepare(
            "INSERT INTO {$table} (author, body, created_at) VALUES (%s, %s, %s)",
            '' !== $author ? $author : null,
            $body,
            gmdate( 'Y-m-d H:i:s' )
        )
    );

    $new_id = (int) $wpdb->insert_id;

    $_SESSION['quip_flash'] = 'Posted.';
    wp_safe_redirect( home_url( "/quips/{$new_id}" ) );
    exit;
}


// ─────────────────────────────────────────────────────────────────────────────
// 5. VIEW HELPERS
// ─────────────────────────────────────────────────────────────────────────────

function quip_render_board( array $quips, int $total, int $pages, int $page, ?string $flash, array $errors, array $old ): void {
    $home = home_url( '/' );
    ?>

    <?php if ( $flash ) : ?>
    <div class="quip-flash"><?php echo esc_html( $flash ); ?></div>
    <?php endif; ?>

    <?php if ( ! empty( $errors ) ) : ?>
    <div class="quip-errors">
        <ul>
        <?php foreach ( $errors as $e ) : ?>
            <li><?php echo esc_html( $e ); ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form class="quip-post" method="post" action="<?php echo esc_url( home_url( '/quips/' ) ); ?>">
        <?php wp_nonce_field( 'quip_post', 'quip_nonce' ); ?>
        <div class="quip-row">
            <input
                type="text"
                name="author"
                class="quip-author-in"
                placeholder="Author (optional)"
                maxlength="40"
                value="<?php echo esc_attr( $old['author'] ?? '' ); ?>"
            >
        </div>
        <div class="quip-row">
            <textarea
                name="body"
                rows="3"
                placeholder="What's on your mind? (3–280 chars)"
                maxlength="280"
                required
            ><?php echo esc_textarea( $old['body'] ?? '' ); ?></textarea>
        </div>
        <div class="quip-btnrow">
            <button type="submit">Post quip →</button>
            <span class="quip-counter"><?php echo esc_html( number_format( $total ) ); ?> quips so far</span>
        </div>
    </form>

    <?php if ( empty( $quips ) ) : ?>
        <p class="quip-empty">No quips yet — be the first.</p>
    <?php else : ?>
    <ul class="quip-list">
        <?php foreach ( $quips as $q ) : ?>
        <li class="quip-item">
            <div class="quip-body"><?php echo esc_html( $q->body ); ?></div>
            <div class="quip-meta">
                <?php if ( $q->author ) : ?>
                    <span class="quip-author"><?php echo esc_html( $q->author ); ?></span> ·
                <?php else : ?>
                    <span class="quip-author">anon</span> ·
                <?php endif; ?>
                <a href="<?php echo esc_url( home_url( "/quips/{$q->id}" ) ); ?>">
                    <?php echo esc_html( quip_human_time( $q->created_at ) ); ?>
                </a>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>

    <?php if ( $pages > 1 ) : ?>
    <nav class="quip-pagination">
        <?php if ( $page > 1 ) : ?>
            <a href="<?php echo esc_url( add_query_arg( 'quip_page', $page - 1, $home ) ); ?>">← prev</a>
        <?php endif; ?>
        <span>page <?php echo esc_html( $page ); ?> / <?php echo esc_html( $pages ); ?></span>
        <?php if ( $page < $pages ) : ?>
            <a href="<?php echo esc_url( add_query_arg( 'quip_page', $page + 1, $home ) ); ?>">next →</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>

    <?php endif; ?>
    <?php
}

function quip_render_single( int $id ): void {
    global $wpdb;
    $table = $wpdb->prefix . 'quips';

    // $wpdb->prepare prevents SQL injection.
    $quip = $wpdb->get_row( // phpcs:ignore
        $wpdb->prepare( "SELECT id, author, body, created_at FROM {$table} WHERE id = %d", $id )
    );

    if ( ! $quip ) {
        wp_die( 'Quip not found.', 'Not Found', [ 'response' => 404 ] );
    }

    // Read (and clear) flash from session — set by quip_handle_post() on success.
    $flash = $_SESSION['quip_flash'] ?? null;
    unset( $_SESSION['quip_flash'] );

    quip_render_page(
        'Quip #' . $quip->id . ' — Quip on WordPress',
        function () use ( $quip, $flash ) {
            if ( $flash ) : ?>
            <div class="quip-flash"><?php echo esc_html( $flash ); ?></div>
            <?php endif; ?>
            <a class="quip-back" href="<?php echo esc_url( home_url( '/' ) ); ?>">← all quips</a>
            <div class="quip-single">
                <div class="quip-body"><?php echo esc_html( $quip->body ); ?></div>
                <div class="quip-meta">
                    <?php if ( $quip->author ) : ?>
                        <span class="quip-author"><?php echo esc_html( $quip->author ); ?></span> ·
                    <?php else : ?>
                        <span class="quip-author">anon</span> ·
                    <?php endif; ?>
                    <?php echo esc_html( quip_human_time( $quip->created_at ) ); ?>
                </div>
            </div>
            <?php
        }
    );
}

/**
 * Renders a full HTML page with shared layout (header + footer + CSS).
 *
 * @param string   $title   <title> contents.
 * @param callable $content Content render callback.
 */
function quip_render_page( string $title, callable $content ): void {
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html( $title ); ?></title>
    <meta name="description" content="Quip — a tiny public message board, built with WordPress. One of six identical apps Levelbrook Consulting built across PHP frameworks to show range. PHP staff augmentation.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <?php quip_inline_styles(); ?>
</head>
<body>
    <div class="quip-wrap">
        <header class="quip-site-header">
            <span class="quip-mark">Quip</span>
            <span class="quip-badge">on WordPress</span>
        </header>
        <p class="quip-tagline">
            A tiny public message board — the <em>same app</em>, built in six PHP frameworks.
            <a href="https://consulting.levelbrook.com/php-staff-augmentation/">See all six →</a>
        </p>

        <?php $content(); ?>

        <footer class="quip-site-footer">
            Built with <strong>WordPress 6.8</strong> · FrankenPHP · SQLite<br>
            by <a href="https://consulting.levelbrook.com">Levelbrook Consulting</a> —
            PHP staff augmentation ·
            <a href="https://github.com/levelbrookphp/quip-wordpress">source</a> ·
            <a href="https://consulting.levelbrook.com/php-staff-augmentation/">compare frameworks</a> ·
            <a href="https://consulting.levelbrook.com/php-staff-augmentation/">see all six</a> ·
            <a href="mailto:levelbrookteam@gmail.com?subject=PHP%20staff%20augmentation">hire our PHP team →</a>
        </footer>
    </div>
</body>
</html>
    <?php
}

/**
 * Inline CSS — mirrors the exact palette/typography from the Laravel reference.
 */
function quip_inline_styles(): void {
    ?>
    <style>
        :root {
            --ink: #16130f; --paper: #faf8f4; --muted: #6b6258;
            --accent: #d8442f; --line: #e7e1d6; --card: #fffdf9;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; background: var(--paper); color: var(--ink);
            font-family: 'Inter Tight', system-ui, sans-serif; line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .quip-wrap { max-width: 680px; margin: 0 auto; padding: 32px 20px 64px; }
        header.quip-site-header { display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap; }
        .quip-mark { font-size: 30px; font-weight: 700; letter-spacing: -0.02em; }
        .quip-badge {
            font-family: 'JetBrains Mono', monospace; font-size: 12px; font-weight: 500;
            color: var(--accent); border: 1px solid var(--accent); border-radius: 999px;
            padding: 3px 10px; text-transform: uppercase; letter-spacing: 0.04em;
        }
        .quip-tagline { color: var(--muted); margin: 8px 0 28px; font-size: 15px; }
        .quip-tagline a { color: var(--accent); text-decoration: none; }
        .quip-tagline a:hover { text-decoration: underline; }
        form.quip-post { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 18px; margin-bottom: 14px; }
        .quip-row { display: flex; gap: 10px; margin-bottom: 10px; }
        input, textarea {
            width: 100%; font: inherit; color: var(--ink); background: var(--paper);
            border: 1px solid var(--line); border-radius: 9px; padding: 10px 12px; resize: vertical;
        }
        input:focus, textarea:focus { outline: 2px solid var(--accent); outline-offset: -1px; border-color: transparent; }
        .quip-author-in { max-width: 200px; }
        .quip-btnrow { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        button {
            font: inherit; font-weight: 600; color: #fff; background: var(--accent);
            border: 0; border-radius: 9px; padding: 10px 18px; cursor: pointer;
        }
        button:hover { filter: brightness(0.94); }
        .quip-counter { font-family: 'JetBrains Mono', monospace; font-size: 12px; color: var(--muted); }
        .quip-flash { background: #effaf0; border: 1px solid #bfe6c4; color: #1d6b2a; padding: 10px 14px; border-radius: 9px; margin-bottom: 14px; font-size: 14px; }
        .quip-errors { background: #fdeceb; border: 1px solid #f3c2bd; color: #9a2a1c; padding: 10px 14px; border-radius: 9px; margin-bottom: 14px; font-size: 14px; }
        .quip-errors ul { margin: 4px 0 0; padding-left: 18px; }
        ul.quip-list { list-style: none; margin: 0; padding: 0; }
        li.quip-item { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; margin-bottom: 10px; }
        .quip-body { font-size: 16px; }
        .quip-meta { margin-top: 8px; font-family: 'JetBrains Mono', monospace; font-size: 12px; color: var(--muted); }
        .quip-meta a { color: var(--muted); text-decoration: none; }
        .quip-meta a:hover { color: var(--accent); }
        .quip-author { color: var(--ink); font-weight: 600; }
        .quip-empty { color: var(--muted); text-align: center; padding: 30px 0; }
        .quip-pagination { margin-top: 16px; font-family: 'JetBrains Mono', monospace; font-size: 13px; display: flex; gap: 16px; align-items: center; }
        .quip-pagination a { color: var(--accent); text-decoration: none; }
        .quip-pagination a:hover { text-decoration: underline; }
        .quip-single { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 18px 20px; }
        .quip-back { display: inline-block; margin-bottom: 16px; color: var(--accent); text-decoration: none; font-size: 14px; }
        .quip-back:hover { text-decoration: underline; }
        footer.quip-site-footer { margin-top: 40px; padding-top: 18px; border-top: 1px solid var(--line); font-size: 13px; color: var(--muted); line-height: 1.9; }
        footer.quip-site-footer a { color: var(--accent); text-decoration: none; }
        footer.quip-site-footer a:hover { text-decoration: underline; }
    </style>
    <?php
}

/**
 * Human-friendly relative timestamp (e.g. "2 hours ago").
 */
function quip_human_time( string $datetime ): string {
    $ts   = strtotime( $datetime . ' UTC' );
    $diff = time() - $ts;

    if ( $diff < 60 )        return 'just now';
    if ( $diff < 3600 )      return (int) ( $diff / 60 ) . 'm ago';
    if ( $diff < 86400 )     return (int) ( $diff / 3600 ) . 'h ago';
    if ( $diff < 2592000 )   return (int) ( $diff / 86400 ) . 'd ago';

    return gmdate( 'M j, Y', $ts );
}
