<?php
/**
 * Quip Theme — index.php
 *
 * The catch-all template. Renders the page content (which contains [quip_board])
 * inside our shared layout — same typography/palette/header/footer as the rest of
 * the Levelbrook PHP demo family (matches quip-laravel verbatim).
 *
 * WordPress template hierarchy: index.php is the final fallback for any request,
 * page.php would be used for static pages, single.php for posts, etc. We use
 * index.php for everything so this theme stays minimal.
 */
get_header();
?>

<?php
if ( have_posts() ) :
    while ( have_posts() ) :
        the_post();
        the_content();
    endwhile;
endif;
?>

<?php get_footer(); ?>
