<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\HouseholderResource;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\Householder;

class AuthController extends Controller
{
    protected $householderRepository;

    public function __construct(HouseholderRepositoryInterface $householderRepository)
    {
        $this->householderRepository = $householderRepository;
    }

    public function register(RegisterRequest $request)
    {
        // data từ request đã được validate
        $data = $request->validated();

        // Tạo householder mới
        $householder = $this->householderRepository->create($data);

        // Trả về Response
        return response()->json([
            'success' => true,
            'message' => 'Đăng ký thành công.',
            'data'    => new HouseholderResource($householder),
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $householder = $this->householderRepository->findByEmail($request->email);

        if ($householder && Hash::check($request->password, $householder->password)) {

            if ($householder->status === Householder::STATUS_INACTIVE) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản của bạn đã bị khóa.'
                ], 403);
            }

            $token = $householder->createToken('householder-token')->accessToken;

            return response()->json([
                'success' => true,
                'message' => 'Đăng nhập thành công.',
                'data'    => new HouseholderResource($householder),
                'token'   => $token
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Email hoặc mật khẩu không chính xác.'
        ], 401);
    }


    public function profile(Request $request)
    {
        $householder = $request->user();

        return response()->json([
            'success' => true,
            'data'    => new HouseholderResource($householder)
        ], 200);
    }


    public function logout(Request $request)
    {
        $token = $request->user()->token();

        $token->revoke();

        return response()->json([
            'success' => true,
            'message' => 'Đăng xuất thành công!'
        ], 200);
    }
}
