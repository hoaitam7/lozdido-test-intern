<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePriceItemRequest;
use App\Repositories\Interfaces\PriceItemRepositoryInterface;
use App\Http\Resources\PriceItemResource;

class PriceItemController extends Controller
{
    protected $priceItemRepository;

    public function __construct(PriceItemRepositoryInterface $priceItemRepository)
    {
        $this->priceItemRepository = $priceItemRepository;
    }

    public function store(StorePriceItemRequest $request)
    {
        $priceItem = $this->priceItemRepository->create($request->validated());

        return response()->json([
            'message' => 'Tạo dịch vụ thành công',
            'data'    => new PriceItemResource($priceItem)
        ], 201);
    }

    public function index()
    {
        $priceItems = $this->priceItemRepository->all();
        return response()->json([
            'message' => 'Danh sách dịch vụ',
            'data' => PriceItemResource::collection($priceItems)
        ], 200);
    }

    public function destroy($id)
    {
        $result = $this->priceItemRepository->delete($id);
        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa dịch vụ hoặc dịch vụ không tồn tại.'
            ], 400);
        }
        return response()->json([
            'success' => true,
            'message' => 'Xóa dịch vụ thành công.'
        ], 200);
    }
}
