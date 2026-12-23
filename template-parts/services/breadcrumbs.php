<?php
/** Visible catalog and service breadcrumbs. @package Woo_Dev_Studio */

$breadcrumbs = wpds_service_breadcrumbs();
?>
<nav class="service-breadcrumbs" aria-label="<?php esc_attr_e('Breadcrumbs', 'woo-dev-studio'); ?>">
    <ol>
        <?php foreach ($breadcrumbs as $position => $crumb) : ?>
            <?php if ($position === count($breadcrumbs) - 1) : ?>
                <li aria-current="page"><?php echo esc_html($crumb['name']); ?></li>
            <?php else : ?>
                <li><a href="<?php echo esc_url($crumb['url']); ?>"><?php echo esc_html($crumb['name']); ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
