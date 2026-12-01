<?php

namespace Wolf\Events;

/**
 * Link to the payment page of an event registration (page with the
 * wolf-events/pay block, created by Migration_0_0_2).
 */
class PayLink
{
    public const PAGE_OPTION = 'wolf_events_pay_page';

    /** Null when the payment page does not exist (anymore). */
    public static function url(int $eventId, int $checkoutId, string $token): ?string
    {
        $pageId = (int) get_option(self::PAGE_OPTION, 0);
        $url = $pageId > 0 && get_post_status($pageId) === 'publish' ? get_permalink($pageId) : false;
        if (!is_string($url) || $url === '' || $eventId <= 0 || $checkoutId <= 0 || $token === '') {
            return null;
        }

        return add_query_arg([
            'event_id' => $eventId,
            'checkout_id' => $checkoutId,
            'token' => $token,
        ], $url);
    }
}
