<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterSmartLockAccountRequest;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;
use InvalidArgumentException;
use Service\SmartLockFactory;

class SmartLockController extends Controller
{
    /** @var HouseholderRepositoryInterface */
    protected $householderRepository;

    public function __construct(HouseholderRepositoryInterface $householderRepository)
    {
        $this->householderRepository = $householderRepository;
    }

    public function registerHouseholder(RegisterSmartLockAccountRequest $request, string $provider)
    {
        $householder = $request->user();

        try {
            $result = SmartLockFactory::make($provider)->registerHouseholder([
                'username' => $request->username,
                'password' => $request->password,
                'householder' => $householder,
            ]);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            return $this->sendError(
                $result['response']['errmsg'] ?? 'Dang ky tai khoan smart lock that bai.',
                $result['response'] ?? [],
                $result['status_code'] ?? 400
            );
        }

        /** @var \App\Models\Householder $updatedHouseholder */
        $updatedHouseholder = $this->householderRepository->updateSmartLockAccount(
            $householder->id,
            [
                'provider' => $provider,
                'username' => $result['response']['username'],
                'password' => $request->password,
            ]
        );

        return $this->sendResponse([
            'provider' => $provider,
            'smartlock_account' => $updatedHouseholder ? $updatedHouseholder->smartlock_account : null,
            'provider_response' => $result['response'],
        ], 'Dang ky tai khoan smart lock thanh cong.', 201);
    }
}
