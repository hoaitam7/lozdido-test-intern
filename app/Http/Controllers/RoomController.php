<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Http\Request;
use App\Http\Resources\RoomResource;

class RoomController extends Controller
{

    protected $roomRepository;

    function __construct(RoomRepositoryInterface $roomRepository)
    {
        $this->roomRepository = $roomRepository;
    }

    public function store(StoreRoomRequest $request)
    {
        $room = $this->roomRepository->create($request->validated());
        return response()->json([
            'message' => 'Tạo phòng và gán dịch vụ thành công',
            'data'    => new RoomResource($room)
        ], 201);
    }


    public function show($id)
    {
        $room = $this->roomRepository->findWithDetails($id);

        return new RoomResource($room);
    }


    public function destroy($id)
    {
        $this->roomRepository->delete($id);
        return response()->json([
            'message' => 'Xóa phòng thành công (Soft Delete)'
        ], 200);
    }
}
