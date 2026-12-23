<?php
/** Services section. @package Woo_Dev_Studio */
$services_url = get_post_type_archive_link('service') ?: home_url('/services/');
$service_url = static function (string $slug) use ($services_url): string {
    $service = get_page_by_path($slug, OBJECT, ['service']);
    return $service && $service->post_status === 'publish' ? get_permalink($service) : $services_url;
};
$services = [
    ['01', 'WooCommerce Development', 'High-performing online stores built around your business, customers and plans for growth.', $service_url('woocommerce-development')],
    ['02', 'Custom WordPress', 'Flexible, maintainable WordPress websites with clean code and an effortless editing experience.', $service_url('custom-wordpress-development')],
    ['03', 'Plugin Development', 'Purpose-built plugins and integrations that connect systems and solve complex requirements.', $service_url('custom-wordpress-plugin-development')],
    ['04', 'Support & Growth', 'Dependable technical partnership, ongoing improvements and proactive performance care.', $service_url('woocommerce-maintenance-support')],
];
?>
<section id="services" class="section services">
    <div class="container">
        <div class="section-heading">
            <p class="eyebrow"><span></span> What we do</p>
            <h2>Development that<br><em>moves business</em> forward.</h2>
        </div>
        <div class="services__grid">
            <?php foreach ($services as $service) : ?>
                <?php get_template_part('template-parts/components/service-card', null, ['service' => $service]); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
