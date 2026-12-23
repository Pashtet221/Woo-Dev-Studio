<?php
/**
 * Contact form submission handling.
 *
 * @package Woo_Dev_Studio
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Read the old enquiry parameter only on the site's contact route.
 */
function wpds_legacy_plugin_enquiry_slug(string $url): ?string
{
    $parts = wp_parse_url($url);
    $contact = wp_parse_url(home_url('/contact/'));
    if (
        !$parts
        || untrailingslashit($parts['path'] ?? '') !== untrailingslashit($contact['path'])
        || (isset($parts['host']) && strcasecmp($parts['host'], $contact['host']) !== 0)
    ) {
        return null;
    }

    parse_str($parts['query'] ?? '', $query);
    return isset($query['plugin']) && is_string($query['plugin']) ? sanitize_title($query['plugin']) : null;
}

function wpds_plugin_enquiry(string $slug): ?WP_Post
{
    $plugin = $slug !== '' ? get_page_by_path($slug, OBJECT, ['plugin']) : null;
    return $plugin && $plugin->post_status === 'publish' && $plugin->post_password === '' ? $plugin : null;
}

function wpds_contact_enquiry_url(string $slug): string
{
    $url = home_url('/contact/');
    return $slug !== '' ? add_query_arg('studio_plugin', $slug, $url) : $url;
}

add_action('template_redirect', static function (): void {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }

    // The old parameter is a public CPT query var. Inspect the path before relying on WordPress conditionals.
    $slug = wpds_legacy_plugin_enquiry_slug(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
    if ($slug !== null && wp_safe_redirect(wpds_contact_enquiry_url($slug) . '#contact-form', 301)) {
        exit;
    }
}, 1);

/** Identify the published service requested through a technical scope review. */
function wpds_contact_scope_service($value): ?WP_Post
{
    if (!is_string($value) || $value === '') {
        return null;
    }

    $service = get_page_by_path(sanitize_title(wp_unslash($value)), OBJECT, ['service']);
    return $service && $service->post_status === 'publish' && $service->post_password === '' ? $service : null;
}

/** First-pass review prompts for visitors who arrive with a specific problem. */
function wpds_scope_review_details(string $slug): array
{
    $reviews = [
        'woocommerce-development' => [
            __('Architecture scope review', 'woo-dev-studio'),
            __('Share the store URL or brief and one requirement around your catalog, checkout, or operations. The first reply identifies the main technical dependency and what we’d review next.', 'woo-dev-studio'),
        ],
        'woocommerce-checkout-plugin-development' => [
            __('Checkout scope review', 'woo-dev-studio'),
            __('Send one example cart, the rule buyers should see, and whether you use Checkout Blocks or the classic checkout. The first reply outlines the compatibility check and the purchase paths to test.', 'woo-dev-studio'),
        ],
        'woocommerce-migration' => [
            __('Migration scope review', 'woo-dev-studio'),
            __('Send your source platform and the records or URLs you need to preserve. The first reply identifies the export sample and cutover questions needed for a migration plan.', 'woo-dev-studio'),
        ],
        'woocommerce-performance-optimization' => [
            __('Performance scope review', 'woo-dev-studio'),
            __('Send one slow URL or admin action and say when it becomes a problem. The first reply identifies where we’d start measuring and any access we’d need.', 'woo-dev-studio'),
        ],
    ];

    return $reviews[$slug] ?? [
        __('Technical scope review', 'woo-dev-studio'),
        __('Share a URL and one concrete example of what you want to change. The first reply suggests what to review and what information we’ll need.', 'woo-dev-studio'),
    ];
}
