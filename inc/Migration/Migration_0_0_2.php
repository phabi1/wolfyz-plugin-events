<?php

namespace Wolf\Events\Migration;

use Wolf\Core\Migration\MigrationInterface;
use Wolf\Events\PayLink;

/** Payment page of the event registrations (wolf-events/pay block). */
class Migration_0_0_2 implements MigrationInterface
{
    public function up()
    {
        $pageId = (int) get_option(PayLink::PAGE_OPTION, 0);
        if ($pageId > 0 && get_post($pageId)) {
            return;
        }

        $pageId = wp_insert_post([
            'post_title' => __('Paiement de votre inscription', 'wolf-events'),
            'post_content' => '<!-- wp:wolf-events/pay /-->',
            'post_status' => 'publish',
            'post_type' => 'page',
        ]);

        update_option(PayLink::PAGE_OPTION, $pageId, false);
    }

    public function down()
    {
    }
}
