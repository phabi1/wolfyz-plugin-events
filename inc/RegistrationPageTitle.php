<?php

namespace Wolf\Events;

use Wolf\Core\Plugin as Core;

/**
 * On the page showing the registration form, the title of the event of
 * ?event_id replaces the page title (heading and browser tab). Without an
 * event, or when the API does not answer, the page keeps its own title.
 */
class RegistrationPageTitle
{
    private const BLOCK = 'wolf-events/registration-form';
    private const CACHE_TTL = 10 * MINUTE_IN_SECONDS;

    /** @var array<int, string|null> event titles fetched during the request */
    private array $titles = [];

    public function register(): void
    {
        add_filter('the_title', [$this, 'filterTitle'], 10, 2);
        add_filter('document_title_parts', [$this, 'filterDocumentTitle']);
    }

    public function filterTitle($title, $postId = 0)
    {
        if ((int) $postId <= 0 || (int) $postId !== $this->registrationPageId()) {
            return $title;
        }

        $eventTitle = $this->eventTitle();

        return $eventTitle !== null ? esc_html($eventTitle) : $title;
    }

    public function filterDocumentTitle($parts)
    {
        if ($this->registrationPageId() === 0) {
            return $parts;
        }

        $eventTitle = $this->eventTitle();
        if ($eventTitle !== null && is_array($parts)) {
            // Escaped by wp_get_document_title().
            $parts['title'] = $eventTitle;
        }

        return $parts;
    }

    /** ID of the page being shown when it holds the registration form, else 0. */
    private function registrationPageId(): int
    {
        if (!is_page()) {
            return 0;
        }
        $page = get_queried_object();

        return $page instanceof \WP_Post && has_block(self::BLOCK, $page) ? (int) $page->ID : 0;
    }

    private function eventTitle(): ?string
    {
        $eventId = isset($_GET['event_id']) && is_scalar($_GET['event_id']) ? absint($_GET['event_id']) : 0;
        if ($eventId <= 0) {
            return null;
        }
        if (array_key_exists($eventId, $this->titles)) {
            return $this->titles[$eventId];
        }

        $key = 'wolf_events_title_' . $eventId;
        $cached = get_transient($key);
        if (is_string($cached)) {
            return $this->titles[$eventId] = $cached !== '' ? $cached : null;
        }

        $title = null;
        try {
            $infos = Core::getContainer()->get('wolf.use-case.bus')->execute('wolf-events.get_event', ['id' => $eventId]);
            $value = is_array($infos) ? ($infos['event']['title'] ?? null) : null;
            if (is_string($value) && trim($value) !== '') {
                $title = trim($value);
            }
        } catch (\Throwable $e) {
            // Unknown event or API unreachable: keep the page title, retry later.
            return $this->titles[$eventId] = null;
        }
        // An event without title is cached too (empty string), not retried at each view.
        set_transient($key, $title ?? '', self::CACHE_TTL);

        return $this->titles[$eventId] = $title;
    }
}
