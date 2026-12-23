<?php
/** Structured data for the studio and its service catalog. @package Woo_Dev_Studio */

if (!defined('ABSPATH')) {
    exit;
}

/** Visible service breadcrumbs, shared by HTML and JSON-LD. */
function wpds_service_breadcrumbs(): array
{
    if (!is_singular('service') && !is_post_type_archive('service')) {
        return [];
    }

    $items = [
        ['name' => __('Home', 'woo-dev-studio'), 'url' => home_url('/')],
        ['name' => __('Services', 'woo-dev-studio'), 'url' => get_post_type_archive_link('service')],
    ];

    if (is_singular('service')) {
        $service = get_queried_object();
        $hub_slug = wpds_service_hubs()[$service->post_name] ?? '';
        if ($hub_slug !== '') {
            $hub = get_page_by_path($hub_slug, OBJECT, ['service']);
            if ($hub && $hub->post_status === 'publish' && $hub->post_password === '') {
                $items[] = ['name' => get_the_title($hub), 'url' => get_permalink($hub)];
            }
        }
        $items[] = ['name' => get_the_title($service), 'url' => get_permalink($service)];
    }

    return $items;
}

function wpds_studio_schema(array $graph): array
{
    $home = home_url('/');
    $studio_id = $home . '#organization';
    $organization_key = 'wpds_organization';
    foreach ($graph as $key => $node) {
        $types = (array) ($node['@type'] ?? []);
        if (!in_array('Organization', $types, true)) {
            continue;
        }

        // Rank Math may assign both types to its Person. Keep that identity
        // available to bylines and publish the studio as a separate entity.
        if (in_array('Person', $types, true)) {
            $graph[$key]['@type'] = array_values(array_diff($types, ['Organization']));
        } elseif (!empty($node['@id'])) {
            $studio_id = $node['@id'];
            $organization_key = $key;
        }
    }

    $graph[$organization_key] = ($graph[$organization_key] ?? []) + [
        '@type' => 'Organization',
        '@id' => $studio_id,
        'name' => 'Woo Dev Studio',
        'url' => $home,
    ];

    foreach ($graph as &$node) {
        if (in_array('WebSite', (array) ($node['@type'] ?? []), true)) {
            $node['publisher'] = ['@id' => $studio_id];
        }
    }
    unset($node);

    $crumbs = wpds_service_breadcrumbs();
    if (!$crumbs) {
        return $graph;
    }

    $url = end($crumbs)['url'];
    $breadcrumbs_id = $url . '#breadcrumb';
    $replaced_ids = [];
    foreach ($graph as $key => $node) {
        if (in_array('BreadcrumbList', (array) ($node['@type'] ?? []), true)) {
            if (!empty($node['@id'])) {
                $replaced_ids[] = $node['@id'];
            }
            unset($graph[$key]);
        }
    }
    foreach ($graph as &$node) {
        if (in_array($node['breadcrumb']['@id'] ?? '', $replaced_ids, true)) {
            $node['breadcrumb'] = ['@id' => $breadcrumbs_id];
        }
    }
    unset($node);

    $items = [];
    foreach ($crumbs as $index => $crumb) {
        $items[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb['name'],
            'item' => $crumb['url'],
        ];
    }
    $graph['wpds_breadcrumbs'] = [
        '@type' => 'BreadcrumbList',
        '@id' => $breadcrumbs_id,
        'itemListElement' => $items,
    ];

    if (is_singular('service')) {
        $post_id = get_queried_object_id();
        $types = array_merge([], ...array_map(static fn(array $node): array => (array) ($node['@type'] ?? []), array_values($graph)));
        if (!in_array('Service', $types, true)) {
            $graph['wpds_service'] = [
                '@type' => 'Service',
                '@id' => $url . '#service',
                'url' => $url,
                'name' => get_the_title($post_id),
                'description' => wp_strip_all_tags(wpds_service_field('service_lead', get_the_excerpt($post_id), $post_id)),
                'provider' => ['@id' => $studio_id],
            ];
        }

        $questions = [];
        foreach ((array) wpds_service_field('service_faqs', [], $post_id) as $faq) {
            $question = trim(wp_strip_all_tags($faq['question'] ?? ''));
            $answer = trim(wp_strip_all_tags($faq['answer'] ?? ''));
            if ($question !== '' && $answer !== '') {
                $questions[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                ];
            }
        }
        if ($questions && !in_array('FAQPage', $types, true)) {
            $graph['wpds_faq'] = [
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $questions,
            ];
        }
    }

    return $graph;
}

add_filter('rank_math/json_ld', 'wpds_studio_schema', 98);

add_action('wp_head', static function (): void {
    if (did_filter('rank_math/json_ld') || is_404() || is_search()) {
        return;
    }
    $data = ['@context' => 'https://schema.org', '@graph' => array_values(wpds_studio_schema([]))];
    echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>' . "\n";
}, 99);
