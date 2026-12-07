<?php

namespace Wolf\Events\UseCase;

use GuzzleHttp\Client;
use Wolf\Core\UseCase\UseCaseInterface;

/** Events the website can link to (registration button block). */
class ListEventsUseCase implements UseCaseInterface
{
    private Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    public function execute(array $params = [])
    {
        try {
            $response = $this->client->get('/event/registration/events');
            $data = json_decode($response->getBody()->getContents(), true);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to list events', 0, $e);
        }

        return is_array($data['events'] ?? null) ? $data['events'] : [];
    }
}
