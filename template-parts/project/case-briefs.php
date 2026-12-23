<?php
/** Short, qualitative comparisons drawn from published project write-ups. */

$briefs = [
    'custom-shipping-api-integration' => [
        'before' => __('Gelikon needed shoppers to choose a carrier pickup point while placing an order.', 'woo-dev-studio'),
        'after'  => __('A checkout map connects pickup-point selection to the carrier API and the existing WooCommerce shipping plugin.', 'woo-dev-studio'),
    ],
    'woocommerce-sms-notification-system' => [
        'before' => __('The store needed a way to send and manage transactional messages for order and delivery events.', 'woo-dev-studio'),
        'after'  => __('Staff can configure SMS templates, test a message, and inspect send logs inside WordPress.', 'woo-dev-studio'),
    ],
    'woocommerce-bulk-product-management' => [
        'before' => __('Routine catalog changes required switching between the product list and individual product screens.', 'woo-dev-studio'),
        'after'  => __('Store operators can change product names and prices from the WooCommerce Products table without reloading it.', 'woo-dev-studio'),
    ],
];

$published = [];
foreach ($briefs as $slug => $brief) {
    $project = get_page_by_path($slug, OBJECT, ['project']);
    if ($project && $project->post_status === 'publish' && $project->post_password === '') {
        $published[] = [$project, $brief];
    }
}
if (!$published) {
    return;
}
?>
<section class="case-briefs" aria-labelledby="case-briefs-heading">
    <h2 id="case-briefs-heading"><?php esc_html_e('What changed', 'woo-dev-studio'); ?></h2>
    <div class="case-briefs__grid">
        <?php foreach ($published as [$project, $brief]) : ?>
            <article>
                <h3><?php echo esc_html(get_the_title($project)); ?></h3>
                <p><strong><?php esc_html_e('Before', 'woo-dev-studio'); ?></strong> <?php echo esc_html($brief['before']); ?></p>
                <p><strong><?php esc_html_e('After', 'woo-dev-studio'); ?></strong> <?php echo esc_html($brief['after']); ?></p>
                <a class="text-link" href="<?php echo esc_url(get_permalink($project)); ?>" aria-label="<?php echo esc_attr(sprintf(__('Read the %s case study', 'woo-dev-studio'), get_the_title($project))); ?>"><?php esc_html_e('Read case study', 'woo-dev-studio'); ?> <span aria-hidden="true">↗</span></a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
