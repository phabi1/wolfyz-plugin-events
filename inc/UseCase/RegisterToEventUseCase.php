<?php

namespace Wolf\Events\UseCase;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Wolf\Events\Exception\RegistrationRefusedException;
use Wolf\Core\UseCase\UseCaseBus;
use Wolf\Core\UseCase\UseCaseInterface;
use Wolf\Core\Entity\EntityManager;
use Wolf\Events\Entity\Repository\EventRepository;
use Wolf\Events\Entity\Repository\TicketRepository;
use Wolf\Api\CurrentUser;

class RegisterToEventUseCase implements UseCaseInterface
{
    private Client $client;



    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function execute(array $params = [])
    {
        $payload = ['contact' => $params['contact'], 'participants' => $params['participants']];
        if (!empty($params['payment_method'])) {
            $payload['payment_method'] = $params['payment_method'];
        }
        if (!empty($params['message'])) {
            $payload['message'] = $params['message'];
        }
        // Signed in with the club account: link the registration to it
        // ("My registrations" block).
        $subject = CurrentUser::subject();
        if ($subject !== null) {
            $payload['user_id'] = $subject;
        }

        try {
            $res = $this->client->post('/event/registration/' . $params['event_id'] . '/register', [
                'json' => $payload
            ]);
        } catch (ClientException $e) {
            // Refused by the API (e.g. invalid payment method): never show
            // its message as is (technical, English).
            $body = json_decode((string) $e->getResponse()->getBody(), true);
            $message = is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : null;
            throw new RegistrationRefusedException(self::translate($message), 0, $e);
        } catch (GuzzleException $e) {
            // API down, timeout, 5xx: the details only go to the logs.
            error_log('wolf-events: registration to event ' . $params['event_id'] . ' failed: ' . $e->getMessage());
            throw new RegistrationRefusedException(RegistrationRefusedException::GENERIC, 0, $e);
        }

        $data = json_decode($res->getBody()->getContents(), true);
        return $data;
    }

    private static function translate(?string $message): string
    {
        if ($message !== null && str_contains($message, 'Invalid payment method')) {
            return 'Moyen de paiement invalide, veuillez en choisir un autre.';
        }
        if ($message !== null && str_contains($message, 'Registration closed')) {
            return 'Les inscriptions sont closes.';
        }
        return RegistrationRefusedException::GENERIC;
    }
}
