<?php

namespace Wolf\Events\Controller;

use Wolf\Core\Mvc\Controller\AbstractController;
use Wolf\Events\Exception\RegistrationRefusedException;
use Wolf\Events\PayLink;

class RegistrationController extends AbstractController
{
    public function infoAction($request)
    {
        $eventId = (int) $request->get_param('event_id');

        $useCaseBus = $this->getService('wolf.use-case.bus');

        try {
            $res = $useCaseBus->execute('wolf-events.get_event', ['id' => $eventId]);
        } catch (\Exception $e) {
            return new \WP_Error('event_not_found', 'Event not found', ['status' => 404]);
        }

        return $res;
    }

    public function registerAction($request)
    {
        $eventId = (int) $request->get_param('event_id');
        $data = $request->get_json_params();

        $contact = $data['contact'] ?? [];

        if (empty($contact['firstname']) || empty($contact['lastname']) || empty($contact['email'])) {
            return new \WP_Error('invalid_data', 'Prénom, nom et email sont obligatoires', ['status' => 400]);
        }

        if (!is_email($contact['email'])) {
            return new \WP_Error('invalid_email', 'Adresse email invalide', ['status' => 400]);
        }

        $participants = $data['participants'] ?? [];
        if (empty($participants)) {
            return new \WP_Error('no_participants', 'Aucun participant fourni', ['status' => 400]);
        }

        foreach ($participants as $participant) {
            if (empty($participant['firstname']) || empty($participant['lastname'])) {
                return new \WP_Error('invalid_participant', 'Prénom et nom sont obligatoires pour chaque participant', ['status' => 400]);
            }
        }

        $useCaseBus = $this->getService('wolf.use-case.bus');

        try {
            $result = $useCaseBus->execute('wolf-events.register_to_event', [
                'event_id' => $eventId,
                'contact' => $contact,
                'participants' => $participants,
                'payment_method' => is_string($data['payment_method'] ?? null) ? sanitize_text_field($data['payment_method']) : null,
                'message' => is_string($data['message'] ?? null) ? sanitize_textarea_field($data['message']) : null,
            ]);

            $paymentUrl = $result['payment_url'] ?? null;

            return [
                'success' => true,
                'payment_url' => $paymentUrl,
                // To come back to the payment if the visitor leaves the
                // payment page before paying.
                'pay_url' => $paymentUrl && isset($result['checkout_id'], $result['token'])
                    ? PayLink::url($eventId, (int) $result['checkout_id'], (string) $result['token'])
                    : null,
            ];
        } catch (RegistrationRefusedException $e) {
            return new \WP_Error('registration_error', $e->getMessage(), ['status' => 400]);
        } catch (\Throwable $e) {
            // Shown to the visitor: no technical detail (e.g. token provider).
            error_log('wolf-events: registration to event ' . $eventId . ' failed: ' . $e->getMessage());
            return new \WP_Error('registration_error', RegistrationRefusedException::GENERIC, ['status' => 500]);
        }
    }

    public function uploadFileAction($request)
    {
        $eventId = (int) $request->get_param('event_id');
        $file = $request->get_json_params()['file'] ?? null;
        $mimeType = $request->get_json_params()['mime_type'] ?? null;

        $res = $this->getService('wolf.use-case.bus')->execute('wolf-events.upload_file', [
            'id' => $eventId,
            'file' => $file,
            'mime_type' => $mimeType
        ]);

        return $res;
    }

    public function removeFileAction($request)
    {
        $eventId = (int) $request->get_param('event_id');
        $file = $request->get_json_params()['file'] ?? null;

        $res = $this->getService('wolf.use-case.bus')->execute('wolf-events.remove_file', ['id' => $eventId, 'file' => $file]);

        return $res;
    }

    public function downloadFileAction($request)
    {
        $eventId = (int) $request->get_param('event_id');
        $file = $request->get_json_params()['file'] ?? null;

        $res = $this->getService('wolf.use-case.bus')->execute('wolf-events.download_file', ['id' => $eventId, 'file' => $file]);

        return $res;
    }

    public function checkMemberAction($request)
    {
        $eventId = (int) $request->get_param('event_id');
        $requestData = [
            'event_id' => $eventId,
            'firstname' => (string) $request->get_param('firstname'),
            'lastname' => (string) $request->get_param('lastname'),
            'birthdate' => (string) $request->get_param('birthdate'),
        ];

        if ($requestData['firstname'] === '' || $requestData['lastname'] === '' || $requestData['birthdate'] === '') {
            return new \WP_Error('invalid_data', 'Firstname, lastname and birthdate are required', ['status' => 400]);
        }

        try {
            return $this->getService('wolf.use-case.bus')->execute('wolf-events.check_member_exists', $requestData);
        } catch (\Throwable $e) {
            return new \WP_Error('member_check_error', $e->getMessage(), ['status' => 400]);
        }
    }
}