<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignDeviceToBlockRequest;
use App\Http\Resources\DeviceResource;
use App\Repositories\Interfaces\BlockRepositoryInterface;
use App\Repositories\Interfaces\DeviceRepositoryInterface;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Service\SmartLockFactory;

class DeviceController extends Controller
{
    protected $deviceRepository;

    protected $blockRepository;

    public function __construct(
        DeviceRepositoryInterface $deviceRepository,
        BlockRepositoryInterface $blockRepository
    )
    {
        $this->deviceRepository = $deviceRepository;
        $this->blockRepository = $blockRepository;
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

        $device = $this->deviceRepository->assignToBlock(
            (int) $deviceId,
            $householderId,
            $provider,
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
}
