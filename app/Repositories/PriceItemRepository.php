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
        $priceItem = PriceItem::findOrFail($id);
        $isUsed = $priceItem->rooms()->exists();
        if ($isUsed) {
            return false; // Không thể xóa nếu dịch vụ đang được sử dụng
        }
        return $priceItem->delete();
    }
}
