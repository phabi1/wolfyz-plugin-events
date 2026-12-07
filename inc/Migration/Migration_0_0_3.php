<?php

namespace Wolf\Events\Migration;

use Wolf\Core\Migration\MigrationInterface;
use Wolf\Events\Profile\EventsSection;
use Wolf\Events\RegistrationLink;

/**
 * Pages showing the event blocks: registration form, payment result and
 * "Mes inscriptions". A published page that already shows the block is
 * reused instead of creating a duplicate.
 */
class Migration_0_0_3 implements MigrationInterface
{
    public function up()
    {
        $this->createPage(
            RegistrationLink::PAGE_OPTION,
            'Inscription à un événement',
            'wolf-events/registration-form'
        );

        $this->createPage(
            'wolf_events_result_page',
            'Résultat du paiement',
            'wolf-events/result'
        );

        $this->createPage(
            EventsSection::PAGE_OPTION,
            'Mes événements',
            'wolf-events/my-registrations'
        );
    }

    public function down()
    {
    }

    private function createPage(string $name, string $title, string $block)
    {
        $pageId = (int) get_option($name, 0);

        if ($pageId > 0 && get_post($pageId)) {
            return;
        }

        $pageId = $this->findPageWithBlock($block);

        if ($pageId === 0) {
            $pageId = wp_insert_post([
                'post_title' => $title,
                'post_content' => '<!-- wp:' . $block . ' /-->',
                'post_status' => 'publish',
                'post_type' => 'page',
            ]);
        }

        update_option($name, $pageId, false);
    }

    private function findPageWithBlock(string $block): int
    {
        global $wpdb;

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID LIMIT 1",
            '%' . $wpdb->esc_like('<!-- wp:' . $block) . '%'
        ));
    }
}
