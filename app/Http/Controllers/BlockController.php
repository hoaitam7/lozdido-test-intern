<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBlockRequest;
use App\Http\Requests\UpdateBlockRequest;
use App\Http\Resources\BlockResource;
use App\Repositories\Interfaces\BlockRepositoryInterface;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    protected $blockRepository;

    public function __construct(BlockRepositoryInterface $blockRepository)
    {
        $this->blockRepository = $blockRepository;
    }

    public function index(Request $request)
    {
        $blocks = $this->blockRepository->getAll($request->user()->id);

        if ($blocks->isEmpty()) {
            return $this->sendResponse(
                null,
                'Chưa có block nào.'
            );
        }

        return $this->sendResponse(
            BlockResource::collection($blocks),
            'Lấy danh sách block thành công.'
        );
    }

    public function store(StoreBlockRequest $request)
    {
        $block = $this->blockRepository->create(
            $request->validated(),
            $request->user()->id
        );

        return $this->sendResponse(
            new BlockResource($block),
            'Tạo block thành công.',
            201
        );
    }

    public function show(Request $request, $id)
    {
        $block = $this->blockRepository->findByIdWithRoomsAndDevices((int) $id, $request->user()->id);

        if (!$block) {
            return $this->sendError('Không tìm thấy block.', [], 404);
        }

        return $this->sendResponse(new BlockResource($block));
    }

    public function update(UpdateBlockRequest $request, $id)
    {
        $block = $this->blockRepository->update(
            (int) $id,
            $request->validated(),
            $request->user()->id
        );

        if (!$block) {
            return $this->sendError('Không tìm thấy block để cập nhật.', [], 404);
        }

        return $this->sendResponse(
            new BlockResource($block),
            'Cập nhật block thành công.'
        );
    }

    public function destroy(Request $request, $id)
    {
        $deleted = $this->blockRepository->delete((int) $id, $request->user()->id);

        if (!$deleted) {
            return $this->sendError('Không tìm thấy block để xóa.', [], 404);
        }

        return $this->sendResponse([], 'Xóa block thành công.');
    }
}
