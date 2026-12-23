<?php
/**
 * Contact page template.
 *
 * @package Woo_Dev_Studio
 */

if (!defined('ABSPATH')) {
    exit;
}

$plugin_slug = isset($_GET['studio_plugin']) && is_string($_GET['studio_plugin'])
    ? sanitize_title(wp_unslash($_GET['studio_plugin']))
    : '';
$plugin = wpds_plugin_enquiry($plugin_slug);
$scope = wpds_contact_scope_service($_GET['scope_review'] ?? null);
$enquiry_form = shortcode_exists('contact-form-7')
    ? get_page_by_path('woo-dev-studio-project-enquiry', OBJECT, ['wpcf7_contact_form'])
    : null;

get_header();
?>
<main id="main" class="site-main contact-page">
    <section class="contact-hero">
        <div class="container contact-hero__inner">
            <p class="eyebrow"><span></span> Contact the studio</p>
            <h1>Let’s make your next<br><em>build count.</em></h1>
            <div class="contact-hero__copy">
                <p>Tell us what you’re building, improving or untangling. You’ll hear directly from the developer working on your project.</p>
                <span>Based in Europe<br>Working worldwide</span>
            </div>
        </div>
    </section>

    <section class="contact-options section" aria-labelledby="contact-options-title">
        <div class="container">
            <div class="section-heading contact-options__heading">
                <p class="eyebrow"><span></span> Three ways to connect</p>
                <h2 id="contact-options-title">Choose what works<br><em>for you.</em></h2>
            </div>
            <div class="contact-options__grid">
                <a class="contact-channel contact-channel--primary" href="mailto:hello@woodevstudio.com">
                    <span class="contact-icon contact-icon--mail" aria-hidden="true"></span>
                    <div><small>Best for direct enquiries</small><h3>Email</h3><p>hello@woodevstudio.com</p></div>
                    <span class="contact-channel__arrow" aria-hidden="true">↗</span>
                </a>
                <a class="contact-channel" href="#contact-form">
                    <span class="contact-icon contact-icon--form" aria-hidden="true"></span>
                    <div><small>Best for project briefs</small><h3>Project form</h3><p>Share the useful details in one go.</p></div>
                    <span class="contact-channel__arrow" aria-hidden="true">↓</span>
                </a>
                <a class="contact-channel" href="https://www.linkedin.com/in/pavel-damut-142181288" target="_blank" rel="noopener noreferrer">
                    <span class="contact-icon contact-icon--linkedin" aria-hidden="true"></span>
                    <div><small>Connect professionally</small><h3>LinkedIn</h3><p>Pavel Damut</p></div>
                    <span class="contact-channel__arrow" aria-hidden="true">↗</span>
                    <span class="screen-reader-text">Opens in a new tab</span>
                </a>
            </div>
        </div>
    </section>

    <section id="contact-form" class="project-enquiry section" aria-labelledby="project-enquiry-title">
        <div class="container project-enquiry__grid">
            <div class="project-enquiry__intro">
                <span class="contact-icon contact-icon--form project-enquiry__icon" aria-hidden="true"></span>
                <p class="eyebrow"><span></span> Start a conversation</p>
                <?php if ($scope) : ?>
                    <?php [$review_title, $review_description] = wpds_scope_review_details($scope->post_name); ?>
                    <h2 id="project-enquiry-title"><?php echo esc_html($review_title); ?></h2>
                    <p><?php echo esc_html($review_description); ?></p>
                <?php else : ?>
                    <h2 id="project-enquiry-title">Give us the<br><em>full picture.</em></h2>
                    <p>Share a project brief, a link to a walkthrough, or a rough idea.</p>
                <?php endif; ?>
                <div class="project-enquiry__note">
                    <span class="contact-icon contact-icon--mail" aria-hidden="true"></span>
                    <div><strong>Prefer email?</strong><br><a href="mailto:hello@woodevstudio.com">hello@woodevstudio.com ↗</a></div>
                </div>
            </div>

            <div class="project-enquiry__form">
                <?php if ($plugin) : ?>
                    <p><?php echo esc_html(sprintf(__('Plugin enquiry: %s', 'woo-dev-studio'), get_the_title($plugin))); ?></p>
                <?php endif; ?>
                <?php if ($enquiry_form) : ?>
                    <?php echo do_shortcode(sprintf('[contact-form-7 id="%d"]', $enquiry_form->ID)); ?>
                <?php else : ?>
                    <p><?php esc_html_e('Please email us to discuss your project.', 'woo-dev-studio'); ?></p>
                    <p><a href="mailto:hello@woodevstudio.com">hello@woodevstudio.com</a></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php get_footer();
