<?php

namespace Wolf\Events\Profile;

/**
 * "Mes événements" section of the profile page (wolf-profile plugin): a link
 * to the page that shows the "Mes inscriptions" block, whose id is in the
 * wolf_events_my_registrations_page option (created by Migration_0_0_3).
 */
class EventsSection
{
    public const PAGE_OPTION = 'wolf_events_my_registrations_page';

    public function register(): void
    {
        add_filter('wolf_profile_blocks', function (array $blocks) {
            $blocks['events'] = [
                'title' => __('Mes événements', 'wolf-events'),
                'priority' => 30,
                'render' => [$this, 'render'],
            ];
            return $blocks;
        });
    }

    /** Empty (section hidden) when the page is not set or not published. */
    public function render(): string
    {
        $pageId = (int) get_option(self::PAGE_OPTION, 0);
        if ($pageId <= 0 || get_post_status($pageId) !== 'publish') {
            return '';
        }

        $url = get_permalink($pageId);
        if (!is_string($url) || $url === '') {
            return '';
        }

        ob_start();
        ?>
        <p><?php esc_html_e('Retrouvez vos inscriptions aux événements du club.', 'wolf-events'); ?></p>
        <a class="wp-element-button" href="<?php echo esc_url($url); ?>"><?php esc_html_e('Voir mes événements', 'wolf-events'); ?></a>
        <?php
        return (string) ob_get_clean();
    }
}
