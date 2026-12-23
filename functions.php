<?php
/**
 * Woo Dev Studio theme bootstrap.
 *
 * Keep this file small. Theme features should be split into dedicated files
 * as the project grows.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ]);

    register_nav_menus([
        'primary' => __('Primary Menu', 'woo-dev-studio'),
        'footer'  => __('Footer Menu', 'woo-dev-studio'),
    ]);
});

add_action('wp_enqueue_scripts', static function (): void {
    $theme = wp_get_theme();

    wp_enqueue_style(
        'woo-dev-studio',
        get_stylesheet_uri(),
        [],
        $theme->get('Version')
    );

    wp_enqueue_script(
        'woo-dev-studio-navigation',
        get_theme_file_uri('assets/js/navigation.js'),
        [],
        $theme->get('Version'),
        true
    );

    wp_enqueue_script(
        'woo-dev-studio-motion',
        get_theme_file_uri('assets/js/motion.js'),
        [],
        $theme->get('Version'),
        true
    );

    wp_enqueue_script(
        'woo-dev-studio-cookie-banner',
        get_theme_file_uri('assets/js/cookie-banner.js'),
        [],
        $theme->get('Version'),
        true
    );

    if (is_singular(['project', 'wpds-case']) || is_page_template('page-case-study.php')) {
        wp_enqueue_script(
            'woo-dev-studio-image-viewer',
            get_theme_file_uri('assets/js/image-viewer.js'),
            [],
            $theme->get('Version'),
            true
        );
    }
});

require_once get_theme_file_path('inc/projects.php');
require_once get_theme_file_path('inc/services.php');
require_once get_theme_file_path('inc/contact.php');
require_once get_theme_file_path('inc/analytics.php');
require_once get_theme_file_path('inc/blog.php');
require_once get_theme_file_path('inc/plugin-library.php');
require_once get_theme_file_path('inc/schema.php');
