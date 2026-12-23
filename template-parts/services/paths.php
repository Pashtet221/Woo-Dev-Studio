<?php
/** Direct paths for common commerce problems. @package Woo_Dev_Studio */

$paths = [
    'woocommerce-development' => [__('Build a new store', 'woo-dev-studio'), '⊞'],
    'woocommerce-performance-optimization' => [__('Find what’s slowing the store', 'woo-dev-studio'), '◷'],
    'woocommerce-migration' => [__('Move to WooCommerce', 'woo-dev-studio'), '⇄'],
    'woocommerce-integrations' => [__('Fix a broken integration', 'woo-dev-studio'), '↔'],
    'woocommerce-checkout-plugin-development' => [__('Change how checkout works', 'woo-dev-studio'), '✓'],
];
$links = [];
foreach ($paths as $slug => $path) {
    $service = get_page_by_path($slug, OBJECT, ['service']);
    if ($service && $service->post_status === 'publish' && $service->post_password === '') {
        $links[get_permalink($service)] = $path;
    }
}
if (!$links) {
    return;
}
?>
<nav class="service-paths" aria-labelledby="service-paths-heading">
    <div class="container">
        <h2 id="service-paths-heading"><?php esc_html_e('What do you need help with?', 'woo-dev-studio'); ?></h2>
        <ul>
            <?php foreach ($links as $url => [$label, $icon]) : ?>
                <li>
                    <a class="text-link" href="<?php echo esc_url($url); ?>">
                        <?php if (!empty($args['show_icons'])) : ?>
                            <span class="service-icon" aria-hidden="true"><?php echo esc_html($icon); ?></span>
                        <?php endif; ?>
                        <?php echo esc_html($label); ?> <span aria-hidden="true">↗</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>
