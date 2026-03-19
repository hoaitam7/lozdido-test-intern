<?php

namespace App\Repositories\Interfaces;

interface PriceItemRepositoryInterface
{
    public function create(array $data);
    public function all();
}
