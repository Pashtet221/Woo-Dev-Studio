<?php
/** Services archive. @package Woo_Dev_Studio */
if (!defined('ABSPATH')) { exit; }

get_header();

$service_groups = wpds_service_catalog();
$published_services = [];

foreach (get_posts([
    'post_type' => 'service',
    'post_status' => 'publish',
    'numberposts' => -1,
]) as $service_post) {
    $published_services[$service_post->post_name] = $service_post->ID;
}

$specialties = [];
$additional_services = $published_services;
foreach (wpds_service_hubs() as $specialty => $hub) {
    if (isset($published_services[$specialty], $published_services[$hub])) {
        $specialties[$hub][] = $published_services[$specialty];
        unset($additional_services[$specialty]);
    }
}
$service_count = 0;
foreach ($service_groups as $group) {
    $service_count += count($group['services']);
    foreach ($group['services'] as $service) {
        unset($additional_services[$service['slug']]);
    }
}

if ($additional_services) {
    $specialist_services = [];
    foreach (array_keys($additional_services) as $slug) {
        $specialist_services[] = [
            'slug' => $slug,
            'number' => sprintf('%02d', ++$service_count),
        ];
    }
    $service_groups[] = [
        'id' => 'specialist-services',
        'label' => __('Specialist services', 'woo-dev-studio'),
        'icon' => '◇',
        'services' => $specialist_services,
    ];
}
?>
<main id="main" class="site-main services-archive">
    <section class="catalog-hero">
        <div class="container catalog-hero__inner">
            <?php get_template_part('template-parts/services/breadcrumbs'); ?>
            <p class="eyebrow"><span></span> <?php esc_html_e('WooCommerce engineering studio', 'woo-dev-studio'); ?></p>
            <h1><?php esc_html_e('Specialist development for', 'woo-dev-studio'); ?><br><em><?php esc_html_e('ambitious stores.', 'woo-dev-studio'); ?></em></h1>
            <p class="catalog-hero__intro"><?php esc_html_e('We build, extend and improve custom WooCommerce systems—with the focused engineering expertise complex commerce projects demand.', 'woo-dev-studio'); ?></p>
        </div>
    </section>

    <?php get_template_part('template-parts/services/paths', null, ['show_icons' => true]); ?>

    <section class="section service-catalog" aria-labelledby="services-heading">
        <div class="container">
            <div class="service-catalog__heading">
                <p class="eyebrow"><span></span> <?php esc_html_e('What we do', 'woo-dev-studio'); ?></p>
                <h2 id="services-heading"><?php esc_html_e('Focused development services.', 'woo-dev-studio'); ?><br><em><?php esc_html_e('One technical partner.', 'woo-dev-studio'); ?></em></h2>
            </div>

            <?php foreach ($service_groups as $group) :
                $group_id = $group['id'] ?? 'service-group-' . strtolower($group['label']);
            ?>
                <section class="service-catalog__group" aria-labelledby="<?php echo esc_attr($group_id); ?>">
                    <header class="service-catalog__group-heading">
                        <p id="<?php echo esc_attr($group_id); ?>">
                            <span class="service-icon" aria-hidden="true"><?php echo esc_html($group['icon']); ?></span>
                            <?php echo esc_html($group['label']); ?>
                        </p>
                        <?php if (!empty($group['description'])) : ?><span><?php echo esc_html($group['description']); ?></span><?php endif; ?>
                    </header>
                    <div class="service-catalog__list">
                        <?php foreach ($group['services'] as $service) :
                            $post_id = $published_services[$service['slug']] ?? 0;
                            $title = $post_id ? get_the_title($post_id) : $service['title'];
                            $summary = $post_id ? wpds_service_field('service_card_summary', get_the_excerpt($post_id), $post_id) : $service['summary'];
                            $url = $post_id ? get_permalink($post_id) : '';
                            $classes = 'service-catalog__item' . (!empty($service['featured']) ? ' service-catalog__item--featured' : '');
                        ?>
                            <article id="<?php echo esc_attr($service['slug']); ?>" class="<?php echo esc_attr($classes); ?>">
                                <span class="service-catalog__number"><?php echo esc_html($service['number']); ?></span>
                                <div>
                                    <?php if (!empty($service['featured'])) : ?><p class="service-catalog__flag"><?php esc_html_e('Flagship service', 'woo-dev-studio'); ?></p><?php endif; ?>
                                    <h3>
                                        <?php if ($post_id) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a>
                                        <?php else : ?><?php echo esc_html($title); ?><?php endif; ?>
                                    </h3>
                                    <p><?php echo esc_html($summary); ?></p>
                                    <?php if (!empty($service['capabilities'])) : ?><ul><?php foreach ($service['capabilities'] as $capability) : ?><li><?php echo esc_html($capability); ?></li><?php endforeach; ?></ul><?php endif; ?>
                                    <?php if (!empty($specialties[$service['slug']])) : ?>
                                        <ul class="service-catalog__specialties" aria-label="<?php esc_attr_e('Specialist services', 'woo-dev-studio'); ?>">
                                            <?php foreach ($specialties[$service['slug']] as $specialty_id) : ?>
                                                <li><a href="<?php echo esc_url(get_permalink($specialty_id)); ?>"><?php echo esc_html(get_the_title($specialty_id)); ?></a></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                                <?php if ($post_id) : ?><a class="service-catalog__arrow" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr(sprintf(__('View %s', 'woo-dev-studio'), $title)); ?>"><span aria-hidden="true">↗</span></a><?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="service-cta"><div class="container service-cta__inner"><p class="eyebrow"><span></span> <?php esc_html_e('Start a project', 'woo-dev-studio'); ?></p><h2><?php esc_html_e('Not sure where to start?', 'woo-dev-studio'); ?></h2><p><?php esc_html_e('Tell us what you are building and we will help shape the right technical approach.', 'woo-dev-studio'); ?></p><a class="button" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('Discuss your project', 'woo-dev-studio'); ?> <span aria-hidden="true">↗</span></a></div></section>
</main>
<?php get_footer();
