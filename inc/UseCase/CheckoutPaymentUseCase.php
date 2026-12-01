<?php

namespace Wolf\Events\UseCase;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Wolf\Core\UseCase\UseCaseInterface;

/**
 * Payment page of an event registration, through the API (authorized by the
 * token of the registration):
 *
 * - without payment_method: ['status', 'amount', 'reference', 'event',
 *   'participants', 'payment_methods']
 * - with payment_method: starts the payment, ['redirect_url' => ...]
 *
 * Errors: ['error' => 'not_found' | 'not_pending' | 'invalid_payment_method' | 'failed'].
 */
class CheckoutPaymentUseCase implements UseCaseInterface
{
    public function __construct(private Client $client)
    {
    }

    public function execute(array $params = []): array
    {
        $path = '/event/registration/' . (int) ($params['event_id'] ?? 0)
            . '/checkouts/' . (int) ($params['checkout_id'] ?? 0) . '/payment';
        $token = (string) ($params['token'] ?? '');

        try {
            if (!array_key_exists('payment_method', $params)) {
                $res = $this->client->get($path, ['query' => ['token' => $token]]);
            } else {
                $res = $this->client->post($path, ['json' => [
                    'token' => $token,
                    'payment_method' => (string) $params['payment_method'],
                ]]);
            }
        } catch (ClientException $e) {
            return ['error' => match ($e->getResponse()->getStatusCode()) {
                404 => 'not_found',
                409 => 'not_pending',
                400 => 'invalid_payment_method',
                default => 'failed',
            }];
        }

        return json_decode($res->getBody()->getContents(), true) ?: ['error' => 'failed'];
    }
}
