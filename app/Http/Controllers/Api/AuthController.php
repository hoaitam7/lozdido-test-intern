<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\HouseholderResource;
use App\Models\Householder;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    protected $householderRepository;

    public function __construct(HouseholderRepositoryInterface $householderRepository)
    {
        $this->householderRepository = $householderRepository;
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $householder = $this->householderRepository->create($data);

        return $this->sendResponse(
            new HouseholderResource($householder),
            'Đăng ký thành công.',
            201
        );
    }

    public function login(LoginRequest $request)
    {
        $householder = $this->householderRepository->findByEmail($request->email);

        if ($householder && Hash::check($request->password, $householder->password)) {
            if ($householder->status === Householder::STATUS_INACTIVE) {
                return $this->sendError('Tài khoản của bạn đã bị khóa.', [], 403);
            }

            $token = $householder->createToken('householder-token')->accessToken;

            return $this->sendResponse([
                'user'  => new HouseholderResource($householder),
                'token' => $token,
            ], 'Đăng nhập thành công.');
        }

        return $this->sendError('Email hoặc mật khẩu không chính xác.', [], 401);
    }

    public function profile(Request $request)
    {
        return $this->sendResponse(new HouseholderResource($request->user()));
    }

    public function logout(Request $request)
    {
        $request->user()->token()->revoke();

        return $this->sendResponse([], 'Đăng xuất thành công!');
    }
}
