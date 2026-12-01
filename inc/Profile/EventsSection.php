<?php

namespace Wolf\Events\Profile;

/**
 * "Mes événements" section of the profile page (wolf-profile plugin): a link
 * to the page that shows the "Mes inscriptions" block.
 */
class EventsSection
{
    private const BLOCK = 'wolf-events/my-registrations';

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

    /** Empty (section hidden) when no published page shows the block. */
    public function render(): string
    {
        $url = $this->pageUrl();
        if ($url === null) {
            return '';
        }

        ob_start();
        ?>
        <p><?php esc_html_e('Retrouvez vos inscriptions aux événements du club.', 'wolf-events'); ?></p>
        <a class="wp-element-button" href="<?php echo esc_url($url); ?>"><?php esc_html_e('Voir mes événements', 'wolf-events'); ?></a>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * URL of the first published page showing the "Mes inscriptions" block.
     * Can be set with the wolf_events_my_registrations_url filter.
     */
    private function pageUrl(): ?string
    {
        $url = apply_filters('wolf_events_my_registrations_url', null);
        if (is_string($url) && $url !== '') {
            return $url;
        }

        global $wpdb;
        $pageId = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY menu_order, ID LIMIT 1",
            '%' . $wpdb->esc_like('<!-- wp:' . self::BLOCK) . '%'
        ));
        if (!$pageId) {
            return null;
        }

        $url = get_permalink((int) $pageId);

        return is_string($url) && $url !== '' ? $url : null;
    }
}
