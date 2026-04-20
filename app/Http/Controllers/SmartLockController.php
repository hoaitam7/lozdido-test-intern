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

    /**
     * Khởi tạo controller với repository của householder.
     *
     * @param HouseholderRepositoryInterface $householderRepository Repository dùng để cập nhật dữ liệu householder qua tầng repository.
     * @return void
     */
    public function __construct(HouseholderRepositoryInterface $householderRepository)
    {
        $this->householderRepository = $householderRepository;
    }

    /**
     * Đăng ký tài khoản smart lock cho householder theo provider được chọn.
     *
     * @param RegisterSmartLockAccountRequest $request Request chứa username/password do householder nhập.
     * @param string $provider Tên provider smart lock như ttlock hoặc tuya.
     * @return \Illuminate\Http\JsonResponse Kết quả trả về cho client sau khi gọi provider và lưu smartlock_account.
     */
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
                $result['response']['errmsg'] ?? 'Đăng ký tài khoản smart lock thất bại.',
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
        ], 'Đăng ký tài khoản smart lock thành công.', 201);
    }
}
