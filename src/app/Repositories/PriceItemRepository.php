<?php

namespace App\Repositories;

use App\Models\PriceItem;
use App\Repositories\Interfaces\PriceItemRepositoryInterface;

class PriceItemRepository implements PriceItemRepositoryInterface
{
    public function create(array $data)
    {
        return PriceItem::create($data);
    }

    public function all()
    {
        return PriceItem::all();
    }

    public function delete(int $id)
    {
        $priceItem = PriceItem::where('id', $id)->first();
        if (!$priceItem) {
            return null;
        }
        $priceItem->rooms()->detach();
        return $priceItem->delete();
    }
}
