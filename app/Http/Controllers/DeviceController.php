<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignDeviceToBlockRequest;
use App\Http\Requests\AssignDeviceToRoomRequest;
use App\Http\Resources\DeviceResource;
use App\Repositories\Interfaces\BlockRepositoryInterface;
use App\Repositories\Interfaces\DeviceRepositoryInterface;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Service\SmartLockFactory;

class DeviceController extends Controller
{
    protected $deviceRepository;

    protected $blockRepository;

    protected $roomRepository;

    public function __construct(
        DeviceRepositoryInterface $deviceRepository,
        BlockRepositoryInterface $blockRepository,
        RoomRepositoryInterface $roomRepository
    ) {
        $this->deviceRepository = $deviceRepository;
        $this->blockRepository = $blockRepository;
        $this->roomRepository = $roomRepository;
    }

    public function index(Request $request, string $provider)
    {
        $devices = $this->deviceRepository->getAll(
            $request->user()->id,
            $provider,
            $request->query('status')
        );

        return $this->sendResponse(
            DeviceResource::collection($devices),
            'Lay danh sach thiet bi thanh cong.'
        );
    }

    public function sync(Request $request, string $provider)
    {
        $householder = $request->user();

        $connection = $this->deviceRepository->findConnection($householder->id, $provider);

        if (!$connection) {
            return $this->sendError('Chua co access token smart lock. Vui long lay token truoc khi dong bo thiet bi.', [], 422);
        }

        try {
            $result = SmartLockFactory::make($provider)->listDevices($connection);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            $statusCode = (int) ($result['status_code'] ?? 400);

            return $this->sendError(
                $result['response']['errmsg'] ?? $result['message'] ?? 'Dong bo thiet bi smart lock that bai.',
                $result['response'] ?? [],
                $statusCode >= 400 ? $statusCode : 400
            );
        }

        $syncedDevices = $this->deviceRepository->syncDevices(
            $householder->id,
            $provider,
            $result['devices'] ?? []
        );

        return $this->sendResponse([
            'provider' => $provider,
            'synced_count' => $syncedDevices->count(),
            'devices' => DeviceResource::collection($syncedDevices),
            'provider_response' => $result['response'] ?? [],
        ], 'Dong bo thiet bi smart lock thanh cong.');
    }

    public function assignBlock(AssignDeviceToBlockRequest $request, string $provider, $deviceId)
    {
        $householderId = $request->user()->id;
        $blockId = (int) $request->block_id;

        if (!$this->blockRepository->existsActiveForHouseholder($blockId, $householderId)) {
            return $this->sendError('Khong tim thay block de gan thiet bi.', [], 404);
        }

        $device = $this->deviceRepository->findById(
            (int) $deviceId,
            $householderId,
            $provider
        );

        if (!$device) {
            return $this->sendError('Khong tim thay thiet bi de gan vao block.', [], 404);
        }

        // Một thiết bị chỉ được gán vào một block hoặc một room.
        if ($device->block_id || $device->room_id) {
            return $this->sendError('Thiet bi da duoc gan vao block hoac room.', [], 422);
        }

        $device = $this->deviceRepository->assignToBlock(
            $device,
            $blockId
        );

        if (!$device) {
            return $this->sendError('Khong tim thay thiet bi de gan vao block.', [], 404);
        }

        return $this->sendResponse(
            new DeviceResource($device),
            'Gan thiet bi vao block thanh cong.'
        );
    }

    public function assignRoom(AssignDeviceToRoomRequest $request, string $provider, $deviceId)
    {
        $householderId = $request->user()->id;
        $roomId = (int) $request->room_id;

        $room = $this->roomRepository->findById($roomId, $householderId);

        if (!$room) {
            return $this->sendError('Khong tim thay room de gan thiet bi.', [], 404);
        }

        $device = $this->deviceRepository->findById(
            (int) $deviceId,
            $householderId,
            $provider
        );

        if (!$device) {
            return $this->sendError('Khong tim thay thiet bi de gan vao room.', [], 404);
        }

        // Một thiết bị chỉ được gán vào một block hoặc một room.
        if ($device->block_id || $device->room_id) {
            return $this->sendError('Thiet bi da duoc gan vao block hoac room.', [], 422);
        }

        $device = $this->deviceRepository->assignToRoom(
            $device,
            $room->id
        );

        return $this->sendResponse(
            new DeviceResource($device),
            'Gan thiet bi vao room thanh cong.'
        );
    }
}
