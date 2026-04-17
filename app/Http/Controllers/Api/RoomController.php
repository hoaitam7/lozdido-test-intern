<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreManyRoomsRequest;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    protected $roomRepository;

    public function __construct(RoomRepositoryInterface $roomRepository)
    {
        $this->roomRepository = $roomRepository;
    }

    public function index(Request $request)
    {
        $blockId = $request->query('block_id') ? (int) $request->query('block_id') : null;
        $rooms = $this->roomRepository->getAll($request->user()->id, $blockId);

        return $this->sendResponse(
            RoomResource::collection($rooms),
            'Lay danh sach room thanh cong.'
        );
    }

    public function store(StoreRoomRequest $request)
    {
        $room = $this->roomRepository->create(
            $request->validated(),
            $request->user()->id
        );

        return $this->sendResponse(
            new RoomResource($room),
            'Tao room thanh cong.',
            201
        );
    }

    public function storeMany(StoreManyRoomsRequest $request)
    {
        $rooms = $this->roomRepository->createMany(
            (int) $request->block_id,
            $request->rooms,
            $request->user()->id
        );

        return $this->sendResponse(
            RoomResource::collection($rooms),
            'Tao nhieu room thanh cong.',
            201
        );
    }

    public function show(Request $request, $id)
    {
        $room = $this->roomRepository->findById((int) $id, $request->user()->id);

        if (!$room) {
            return $this->sendError('Khong tim thay room.', [], 404);
        }

        return $this->sendResponse(new RoomResource($room));
    }

    public function update(UpdateRoomRequest $request, $id)
    {
        $room = $this->roomRepository->update(
            (int) $id,
            $request->validated(),
            $request->user()->id
        );

        if (!$room) {
            return $this->sendError('Khong tim thay room de cap nhat.', [], 404);
        }

        return $this->sendResponse(
            new RoomResource($room),
            'Cap nhat room thanh cong.'
        );
    }

    public function destroy(Request $request, $id)
    {
        $deleted = $this->roomRepository->delete((int) $id, $request->user()->id);

        if (!$deleted) {
            return $this->sendError('Khong tim thay room de xoa.', [], 404);
        }

        return $this->sendResponse([], 'Xoa room thanh cong.');
    }
}
