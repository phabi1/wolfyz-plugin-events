<?php

namespace Wolf\Events\Controller;

use Wolf\Core\Mvc\Controller\AbstractController;

/** Events to choose from in the editor (registration button block). */
class EventsController extends AbstractController
{
    public function listAction($request)
    {
        try {
            return $this->getService('wolf.use-case.bus')->execute('wolf-events.list_events', []);
        } catch (\Exception $e) {
            $cause = $e->getPrevious() ? ' (' . $e->getPrevious()->getMessage() . ')' : '';
            error_log('[wolf-events] List of the events: ' . $e->getMessage() . $cause);

            return new \WP_Error('events_unavailable', 'La liste des événements est indisponible.', ['status' => 502]);
        }
    }
}
