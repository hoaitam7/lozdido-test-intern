<?php

namespace App\Repositories\Interfaces;

interface RoomRepositoryInterface
{
    public function findWithDetails(int $id);
    public function create(array $data);
    public function assignPriceItems(int $id, array $priceItemIds);
    public function removePriceItems(int $id, array $priceItemIds);
    public function delete(int $id);
}
