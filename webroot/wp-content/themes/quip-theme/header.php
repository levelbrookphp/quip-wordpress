<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php wp_title('—', true, 'right'); ?><?php bloginfo('name'); ?></title>
    <meta name="description" content="Quip — a tiny public message board, built with WordPress. One of six identical apps Levelbrook Consulting built across PHP frameworks to show range. PHP staff augmentation.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <?php wp_head(); ?>
    <style>
        /* Reset WP's default styles */
        body { margin: 0 !important; padding: 0 !important; }
        /* Hide WP admin bar in the design */
        #wpadminbar { display: none !important; }
        html { margin-top: 0 !important; }
    </style>
</head>
<body <?php body_class(); ?>>
    <div class="quip-wrap">
        <header class="quip-site-header">
            <a href="<?php echo esc_url( home_url('/') ); ?>" class="quip-mark-link">
                <span class="quip-mark">Quip</span>
            </a>
            <span class="quip-badge">on WordPress</span>
        </header>
        <p class="quip-tagline">
            A tiny public message board — the <em>same app</em>, built in six PHP frameworks.
            <a href="https://consulting.levelbrook.com/php-staff-augmentation/">See all six →</a>
        </p>
