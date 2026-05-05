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

        if ($devices->isEmpty()) {
            return $this->sendResponse(
                null,
                'Chưa có thiết bị nào.'
            );
        }

        return $this->sendResponse(
            DeviceResource::collection($devices),
            'Lấy danh sách thiết bị thành công.'
        );
    }

    public function sync(Request $request, string $provider)
    {
        $householder = $request->user();

        $connection = $this->deviceRepository->findConnection($householder->id, $provider);

        if (!$connection) {
            return $this->sendError('Chưa có access token smart lock. Vui lòng lấy token trước khi đồng bộ thiết bị.', [], 422);
        }

        try {
            $result = SmartLockFactory::make($provider)->listDevices($connection);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            $statusCode = (int) ($result['status_code'] ?? 400);

            return $this->sendError(
                $result['response']['errmsg'] ?? $result['message'] ?? 'Đồng bộ thiết bị smart lock thất bại.',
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
        ], 'Đồng bộ thiết bị smart lock thành công.');
    }

    public function assignBlock(AssignDeviceToBlockRequest $request, string $provider, $deviceId)
    {
        $householderId = $request->user()->id;
        $blockId = (int) $request->block_id;

        if (!$this->blockRepository->existsActiveForHouseholder($blockId, $householderId)) {
            return $this->sendError('Không tìm thấy block để gán thiết bị.', [], 404);
        }

        $device = $this->deviceRepository->findById(
            (int) $deviceId,
            $householderId,
            $provider
        );

        if (!$device) {
            return $this->sendError('Không tìm thấy thiết bị để gán vào block.', [], 404);
        }

        if ($device->block_id || $device->room_id) {
            return $this->sendError('Thiết bị đã được gán vào block hoặc room.', [], 422);
        }

        $device = $this->deviceRepository->assignToBlock(
            $device,
            $blockId
        );

        if (!$device) {
            return $this->sendError('Không tìm thấy thiết bị để gán vào block.', [], 404);
        }

        return $this->sendResponse(
            new DeviceResource($device),
            'Gán thiết bị vào block thành công.'
        );
    }

    public function assignRoom(AssignDeviceToRoomRequest $request, string $provider, $deviceId)
    {
        $householderId = $request->user()->id;
        $roomId = (int) $request->room_id;

        $room = $this->roomRepository->findById($roomId, $householderId);

        if (!$room) {
            return $this->sendError('Không tìm thấy room để gán thiết bị.', [], 404);
        }

        $device = $this->deviceRepository->findById(
            (int) $deviceId,
            $householderId,
            $provider
        );

        if (!$device) {
            return $this->sendError('Không tìm thấy thiết bị để gán vào room.', [], 404);
        }

        if ($device->block_id || $device->room_id) {
            return $this->sendError('Thiết bị đã được gán vào block hoặc room.', [], 422);
        }

        $device = $this->deviceRepository->assignToRoom(
            $device,
            $room->id
        );

        return $this->sendResponse(
            new DeviceResource($device),
            'Gán thiết bị vào room thành công.'
        );
    }
}
