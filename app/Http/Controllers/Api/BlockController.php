<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        return $this->sendResponse(
            BlockResource::collection($blocks),
            'Lay danh sach block thanh cong.'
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
            'Tao block thanh cong.',
            201
        );
    }

    public function show(Request $request, $id)
    {
        $block = $this->blockRepository->findById((int) $id, $request->user()->id);

        if (!$block) {
            return $this->sendError('Khong tim thay block.', [], 404);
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
            return $this->sendError('Khong tim thay block de cap nhat.', [], 404);
        }

        return $this->sendResponse(
            new BlockResource($block),
            'Cap nhat block thanh cong.'
        );
    }

    public function destroy(Request $request, $id)
    {
        $deleted = $this->blockRepository->delete((int) $id, $request->user()->id);

        if (!$deleted) {
            return $this->sendError('Khong tim thay block de xoa.', [], 404);
        }

        return $this->sendResponse([], 'Xoa block thanh cong.');
    }
}
