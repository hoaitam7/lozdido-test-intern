<?php

namespace App\Http\Controllers;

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

        if ($rooms->isEmpty()) {
            return $this->sendResponse(
                null,
                'Chưa có phòng nào.'
            );
        }

        return $this->sendResponse(
            RoomResource::collection($rooms),
            'Lấy danh sách room thành công.'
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
            'Tạo room thành công.',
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
            'Tạo nhiều room thành công.',
            201
        );
    }

    public function show(Request $request, $id)
    {
        $room = $this->roomRepository->findByIdWithCustomersAndDevices((int) $id, $request->user()->id);

        if (!$room) {
            return $this->sendError('Không tìm thấy room.', [], 404);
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
            return $this->sendError('Không tìm thấy room để cập nhật.', [], 404);
        }

        return $this->sendResponse(
            new RoomResource($room),
            'Cập nhật room thành công.'
        );
    }

    public function destroy(Request $request, $id)
    {
        $deleted = $this->roomRepository->delete((int) $id, $request->user()->id);

        if (!$deleted) {
            return $this->sendError('Không tìm thấy room để xóa.', [], 404);
        }

        return $this->sendResponse([], 'Xóa room thành công.');
    }
}
