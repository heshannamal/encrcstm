<?php

namespace App\Services;

class EncoreOrderApiService
{
    public function __construct(protected EncoreApiClient $api)
    {
    }

    public function order(int $id): array
    {
        return $this->api->get('v1/orders/get_customer_order_by_id/' . $id);
    }

    /**
     * Fetch multiple customer orders concurrently to retrieve relations (e.g. shipping_label)
     * not included in the order history summary endpoint.
     *
     * @param  array<int, int>  $ids
     * @return array<int, array<string, mixed>>
     */
    public function ordersByIds(array $ids, int $chunkSize = 6): array
    {
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)));

        if (empty($uniqueIds)) {
            return [];
        }

        $results = [];

        foreach (array_chunk($uniqueIds, max(1, $chunkSize)) as $chunk) {
            $endpoints = [];
            foreach ($chunk as $id) {
                $endpoints[$id] = 'v1/orders/get_customer_order_by_id/' . $id;
            }

            foreach ($this->api->getMany($endpoints) as $id => $payload) {
                if (($payload['success'] ?? false) && is_array($payload['data'] ?? null)) {
                    $results[(int) $id] = $payload['data'];
                }
            }
        }

        return $results;
    }

    public function receipt(int $id): array
    {
        return $this->api->get('v1/orders/get_receipt_details/' . $id);
    }

    public function store(array $data): array
    {
        return $this->api->post('v1/orders/store', $data);
    }
}
