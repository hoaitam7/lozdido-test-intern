<?php

namespace App\Http\Controllers;

use App\Http\Resources\DeviceResource;
use App\Models\Device;
use App\Models\IotConnection;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Service\SmartLockFactory;

class DeviceController extends Controller
{
    public function index(Request $request, string $provider)
    {
        $devices = Device::where('householder_id', $request->user()->id)
            ->where('provider', $provider)
            ->where('status', '!=', Device::STATUS_DELETED)
            ->when($request->query('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest('id')
            ->get();

        return $this->sendResponse(
            DeviceResource::collection($devices),
            'Lay danh sach thiet bi thanh cong.'
        );
    }

    public function sync(Request $request, string $provider)
    {
        $householder = $request->user();

        $connection = IotConnection::where('householder_id', $householder->id)
            ->where('provider', $provider)
            ->first();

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

        $syncedDevices = collect($result['devices'] ?? [])->map(function ($device) use ($householder, $provider) {
            return Device::updateOrCreate(
                [
                    'householder_id' => $householder->id,
                    'provider' => $provider,
                    'lockId' => $device['lockId'],
                ],
                [
                    'device_name' => $device['device_name'],
                    'status' => Device::STATUS_ACTIVE,
                ]
            );
        })->values();

        return $this->sendResponse([
            'provider' => $provider,
            'synced_count' => $syncedDevices->count(),
            'devices' => DeviceResource::collection($syncedDevices),
            'provider_response' => $result['response'] ?? [],
        ], 'Dong bo thiet bi smart lock thanh cong.');
    }
}
