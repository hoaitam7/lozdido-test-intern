<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignDeviceToBlockRequest;
use App\Http\Requests\AssignDeviceToRoomRequest;
use App\Http\Requests\SyncSelectedDevicesRequest;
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




    // lấy danh sách thiết bị từ TTLOCK để chủ nhà xem và chọn trước khi đồng bộ vào db nội bộ
    public function discover(Request $request, string $provider)
    {
        $householder = $request->user();
        $result = $this->listProviderDevices($householder->id, $provider);

        if (!$result['success']) {
            return $result['response'];
        }

        $providerDevices = collect($result['result']['devices'] ?? []);
        $existingDevices = $this->deviceRepository->findByLockIds(
            $householder->id,
            $provider,
            $providerDevices->pluck('lockId')->filter()->all()
        )->keyBy('lockId');

        $devices = $providerDevices->map(function ($device) use ($existingDevices) {
            $existingDevice = $existingDevices->get($device['lockId']);

            return [
                'lockId' => $device['lockId'],
                'device_name' => $device['device_name'],
                'already_synced' => (bool) $existingDevice,
                'device_id' => $existingDevice->id ?? null,
                'block_id' => $existingDevice->block_id ?? null,
                'room_id' => $existingDevice->room_id ?? null,
                'status' => $existingDevice->status ?? null,
            ];
        })->values();

        return $this->sendResponse([
            'provider' => $provider,
            'devices' => $devices,
            'provider_response' => $result['result']['response'] ?? [],
        ], 'Lấy danh sách thiết bị smart lock thành công.');
    }

    /// đồng bộ các thiết bị được chủ nhà chọn vào db nội bộ
    public function syncSelected(SyncSelectedDevicesRequest $request, string $provider)
    {
        $householder = $request->user();
        $result = $this->listProviderDevices($householder->id, $provider);

        if (!$result['success']) {
            return $result['response'];
        }

        $selectedLockIds = collect($request->input('lock_ids', []))
            ->map(function ($lockId) {
                return (string) $lockId;
            })
            ->unique()
            ->values();

        $selectedDevices = collect($result['result']['devices'] ?? [])
            ->filter(function ($device) use ($selectedLockIds) {
                return $selectedLockIds->contains((string) ($device['lockId'] ?? ''));
            })
            ->values();

        $availableLockIds = $selectedDevices->pluck('lockId')->map(function ($lockId) {
            return (string) $lockId;
        });

        $missingLockIds = $selectedLockIds
            ->reject(function ($lockId) use ($availableLockIds) {
                return $availableLockIds->contains($lockId);
            })
            ->values();

        if ($missingLockIds->isNotEmpty()) {
            return $this->sendError(
                'Một số thiết bị bạn chọn không còn tồn tại trên TTLock hoặc không thuộc tài khoản hiện tại.',
                [
                    'lock_ids' => $missingLockIds,
                ],
                422
            );
        }

        $syncedDevices = $this->deviceRepository->syncDevices(
            $householder->id,
            $provider,
            $selectedDevices->all()
        );

        return $this->sendResponse([
            'provider' => $provider,
            'synced_count' => $syncedDevices->count(),
            'devices' => DeviceResource::collection($syncedDevices),
            'provider_response' => $result['result']['response'] ?? [],
        ], 'Đồng bộ các thiết bị được chọn thành công.');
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

    protected function listProviderDevices(int $householderId, string $provider): array
    {
        $connection = $this->deviceRepository->findConnection($householderId, $provider);

        if (!$connection) {
            return [
                'success' => false,
                'response' => $this->sendError('Chưa có access token smart lock. Vui lòng lấy token trước khi đồng bộ thiết bị.', [], 422),
            ];
        }

        try {
            $result = SmartLockFactory::make($provider)->listDevices($connection);
        } catch (InvalidArgumentException $exception) {
            return [
                'success' => false,
                'response' => $this->sendError($exception->getMessage(), [], 400),
            ];
        }

        if (empty($result['success'])) {
            $statusCode = (int) ($result['status_code'] ?? 400);

            return [
                'success' => false,
                'response' => $this->sendError(
                    $result['response']['errmsg'] ?? $result['message'] ?? 'Lấy danh sách thiết bị smart lock thất bại.',
                    $result['response'] ?? [],
                    $statusCode >= 400 ? $statusCode : 400
                ),
            ];
        }

        return [
            'success' => true,
            'result' => $result,
        ];
    }
}
