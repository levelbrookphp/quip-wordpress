<?php
/**
 * Quip Theme — functions.php
 *
 * Enqueues the shared CSS (palette/typography from the Laravel reference design)
 * and declares theme support for the minimal features we need.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'quip_theme_setup' );
function quip_theme_setup(): void {
    add_theme_support( 'html5', [ 'search-form', 'comment-form', 'gallery', 'caption' ] );
    add_theme_support( 'title-tag' );
}

add_action( 'wp_enqueue_scripts', 'quip_theme_styles' );
function quip_theme_styles(): void {
    wp_enqueue_style(
        'quip-theme',
        get_stylesheet_uri(),
        [],
        '1.0.0'
    );
    wp_add_inline_style( 'quip-theme', quip_theme_inline_css() );
}

function quip_theme_inline_css(): string {
    return '
        :root {
            --ink: #16130f; --paper: #faf8f4; --muted: #6b6258;
            --accent: #d8442f; --line: #e7e1d6; --card: #fffdf9;
        }
        * { box-sizing: border-box; }
        body {
            background: var(--paper); color: var(--ink);
            font-family: "Inter Tight", system-ui, sans-serif; line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .quip-wrap { max-width: 680px; margin: 0 auto; padding: 32px 20px 64px; }
        header.quip-site-header { display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap; }
        .quip-mark-link { text-decoration: none; color: inherit; }
        .quip-mark { font-size: 30px; font-weight: 700; letter-spacing: -0.02em; }
        .quip-badge {
            font-family: "JetBrains Mono", monospace; font-size: 12px; font-weight: 500;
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
        .quip-counter { font-family: "JetBrains Mono", monospace; font-size: 12px; color: var(--muted); }
        .quip-flash { background: #effaf0; border: 1px solid #bfe6c4; color: #1d6b2a; padding: 10px 14px; border-radius: 9px; margin-bottom: 14px; font-size: 14px; }
        .quip-errors { background: #fdeceb; border: 1px solid #f3c2bd; color: #9a2a1c; padding: 10px 14px; border-radius: 9px; margin-bottom: 14px; font-size: 14px; }
        .quip-errors ul { margin: 4px 0 0; padding-left: 18px; }
        ul.quip-list { list-style: none; margin: 0; padding: 0; }
        li.quip-item { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; margin-bottom: 10px; }
        .quip-body { font-size: 16px; }
        .quip-meta { margin-top: 8px; font-family: "JetBrains Mono", monospace; font-size: 12px; color: var(--muted); }
        .quip-meta a { color: var(--muted); text-decoration: none; }
        .quip-meta a:hover { color: var(--accent); }
        .quip-author { color: var(--ink); font-weight: 600; }
        .quip-empty { color: var(--muted); text-align: center; padding: 30px 0; }
        .quip-pagination { margin-top: 16px; font-family: "JetBrains Mono", monospace; font-size: 13px; display: flex; gap: 16px; align-items: center; }
        .quip-pagination a { color: var(--accent); text-decoration: none; }
        .quip-pagination a:hover { text-decoration: underline; }
        .quip-single { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 18px 20px; }
        .quip-back { display: inline-block; margin-bottom: 16px; color: var(--accent); text-decoration: none; font-size: 14px; }
        .quip-back:hover { text-decoration: underline; }
        footer.quip-site-footer { margin-top: 40px; padding-top: 18px; border-top: 1px solid var(--line); font-size: 13px; color: var(--muted); line-height: 1.9; }
        footer.quip-site-footer a { color: var(--accent); text-decoration: none; }
        footer.quip-site-footer a:hover { text-decoration: underline; }
        /* Hide WP default page title from theme template */
        .entry-title, .page-title { display: none; }
    ';
}
