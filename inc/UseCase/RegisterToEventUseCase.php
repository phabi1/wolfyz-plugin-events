<?php

namespace Wolf\Events\UseCase;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Wolf\Core\UseCase\UseCaseBus;
use Wolf\Core\UseCase\UseCaseInterface;
use Wolf\Core\Entity\EntityManager;
use Wolf\Events\Entity\Repository\EventRepository;
use Wolf\Events\Entity\Repository\TicketRepository;
use Wolf\Events\Auth\CurrentUser;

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
            // Refused by the API (e.g. invalid payment method): keep its
            // message instead of the technical Guzzle one.
            $body = json_decode((string) $e->getResponse()->getBody(), true);
            $message = is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : null;
            throw new \RuntimeException(self::translate($message), 0, $e);
        }

        $data = json_decode($res->getBody()->getContents(), true);
        return $data;
    }

    private static function translate(?string $message): string
    {
        if ($message !== null && str_contains($message, 'Invalid payment method')) {
            return 'Moyen de paiement invalide, veuillez en choisir un autre.';
        }
        return "L'inscription n'a pas pu être enregistrée. Veuillez réessayer.";
    }
}
