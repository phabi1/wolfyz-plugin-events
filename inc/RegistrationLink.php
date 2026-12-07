<?php

namespace Wolf\Events;

/**
 * Link to the registration form of an event (page with the
 * wolf-events/registration-form block, created by Migration_0_0_3).
 */
class RegistrationLink
{
    public const PAGE_OPTION = 'wolf_events_registration_page';

    private const BLOCK = 'wolf-events/registration-form';

    /**
     * Null when there is no event or no registration page. The page can be
     * set with the wolf_events_registration_url filter.
     */
    public static function url(int $eventId): ?string
    {
        if ($eventId <= 0) {
            return null;
        }

        $url = apply_filters('wolf_events_registration_url', null, $eventId);
        if (!is_string($url) || $url === '') {
            $url = self::pageUrl();
        }
        if ($url === null) {
            return null;
        }

        return add_query_arg(['event_id' => $eventId], $url);
    }

    private static function pageUrl(): ?string
    {
        $pageId = (int) get_option(self::PAGE_OPTION, 0);

        if ($pageId <= 0 || get_post_status($pageId) !== 'publish') {
            // The option is set by a migration: fall back to the first page
            // showing the registration form.
            global $wpdb;
            $pageId = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID LIMIT 1",
                '%' . $wpdb->esc_like('<!-- wp:' . self::BLOCK) . '%'
            ));
        }
        if ($pageId <= 0) {
            return null;
        }

        $url = get_permalink($pageId);

        return is_string($url) && $url !== '' ? $url : null;
    }
}
