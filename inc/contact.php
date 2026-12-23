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

/**
 * Process the public contact form and send it to the studio inbox.
 */
function woo_dev_studio_handle_contact_form(): void
{
    $plugin_slug = isset($_POST['studio_plugin']) && is_string($_POST['studio_plugin'])
        ? sanitize_title(wp_unslash($_POST['studio_plugin']))
        : '';
    $plugin = wpds_plugin_enquiry($plugin_slug);
    $redirect = wpds_contact_enquiry_url($plugin ? $plugin->post_name : '');
    $scope = wpds_contact_scope_service($_POST['scope_review'] ?? null);
    if ($scope) {
        $redirect = add_query_arg('scope_review', $scope->post_name, $redirect);
    }

    if (
        !isset($_POST['woo_dev_studio_contact_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woo_dev_studio_contact_nonce'])), 'woo_dev_studio_contact')
    ) {
        wp_safe_redirect(add_query_arg('contact_status', 'invalid', $redirect) . '#contact-form');
        exit;
    }

    // Bots tend to complete hidden fields or submit immediately.
    $honeypot = isset($_POST['company_fax']) ? sanitize_text_field(wp_unslash($_POST['company_fax'])) : '';
    $started  = isset($_POST['form_started']) ? absint($_POST['form_started']) : 0;
    if ($honeypot !== '' || $started === 0 || time() - $started < 2) {
        wp_safe_redirect(add_query_arg('contact_status', 'sent', $redirect) . '#contact-form');
        exit;
    }

    $name         = isset($_POST['contact_name']) ? sanitize_text_field(wp_unslash($_POST['contact_name'])) : '';
    $email        = isset($_POST['contact_email']) ? sanitize_email(wp_unslash($_POST['contact_email'])) : '';
    $company      = isset($_POST['contact_company']) ? sanitize_text_field(wp_unslash($_POST['contact_company'])) : '';
    $website      = isset($_POST['contact_website']) ? esc_url_raw(wp_unslash($_POST['contact_website'])) : '';
    $project_type = isset($_POST['contact_project_type']) ? sanitize_text_field(wp_unslash($_POST['contact_project_type'])) : '';
    $budget       = isset($_POST['contact_budget']) ? sanitize_text_field(wp_unslash($_POST['contact_budget'])) : '';
    $message      = isset($_POST['contact_message']) ? sanitize_textarea_field(wp_unslash($_POST['contact_message'])) : '';
    $consent      = isset($_POST['contact_consent']);

    $context = [];
    foreach (['contact_stack' => 'Current stack', 'contact_volume' => 'Approximate volume', 'contact_deadline' => 'Target date'] as $field => $label) {
        $value = isset($_POST[$field]) && is_string($_POST[$field]) ? sanitize_text_field(wp_unslash($_POST[$field])) : '';
        if ($value !== '') {
            $context[] = $label . ': ' . wp_html_excerpt($value, 180);
        }
    }

    if ($name === '' || !is_email($email) || $message === '' || !$consent) {
        wp_safe_redirect(add_query_arg('contact_status', 'invalid', $redirect) . '#contact-form');
        exit;
    }

    $attachment = '';
    if (!empty($_FILES['contact_attachment']['name'])) {
        if ((int) $_FILES['contact_attachment']['size'] > 10 * MB_IN_BYTES) {
            wp_safe_redirect(add_query_arg('contact_status', 'file', $redirect) . '#contact-form');
            exit;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        $upload = wp_handle_upload(
            $_FILES['contact_attachment'],
            [
                'test_form' => false,
                'mimes'     => [
                    'pdf'      => 'application/pdf',
                    'doc'      => 'application/msword',
                    'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ],
            ]
        );

        if (isset($upload['error']) || empty($upload['file'])) {
            wp_safe_redirect(add_query_arg('contact_status', 'file', $redirect) . '#contact-form');
            exit;
        }
        $attachment = $upload['file'];
    }

    $body = implode("\n", [
        'New enquiry from Woo Dev Studio',
        '',
        'Name: ' . $name,
        'Email: ' . $email,
        'Company: ' . ($company ?: '—'),
        'Website: ' . ($website ?: '—'),
        'Project type: ' . ($project_type ?: '—'),
        'Budget: ' . ($budget ?: '—'),
        ...$context,
        ...($plugin ? ['Studio plugin: ' . wp_strip_all_tags(get_the_title($plugin))] : []),
        ...($scope ? ['Technical scope review: ' . wp_strip_all_tags(get_the_title($scope))] : []),
        '',
        'Project details:',
        $message,
    ]);

    $recipient = apply_filters('woo_dev_studio_contact_recipient', 'hello@woodevstudio.com');
    $sent      = wp_mail(
        $recipient,
        sprintf('New project enquiry from %s', $name),
        $body,
        ['Reply-To: ' . $name . ' <' . $email . '>'],
        $attachment ? [$attachment] : []
    );

    if ($attachment && file_exists($attachment)) {
        wp_delete_file($attachment);
    }

    wp_safe_redirect(add_query_arg('contact_status', $sent ? 'sent' : 'error', $redirect) . '#contact-form');
    exit;
}
add_action('admin_post_nopriv_woo_dev_studio_contact', 'woo_dev_studio_handle_contact_form');
add_action('admin_post_woo_dev_studio_contact', 'woo_dev_studio_handle_contact_form');
