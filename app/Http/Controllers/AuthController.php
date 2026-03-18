<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\UserResource;

class AuthController extends Controller
{
    protected $userRepository;
    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    // đăng ký
    public function register(RegisterRequest $request)
    {
        $user = $this->userRepository->create($request->validated());
        return response()->json([
            'message' => 'Đăng ký thành công',
            'data'    => [
                'user'  => new UserResource($user)
            ]
        ], 201);
    }

    // đăng nhập
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();
        if (!Auth::attempt($credentials)) {
            return response()->json([
                'message' => 'Email hoặc mật khẩu không chính xác.'
            ], 401);
        }
        $user = $this->userRepository->findByEmail($credentials['email']);
        $token = $user->createToken('token')->plainTextToken;
        return response()->json([
            'message' => 'Đăng nhập thành công',
            'data'    => [
                'user'  => new UserResource($user),
                'token' => $token
            ]
        ], 200);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'message' => 'Lấy thông tin tài khoản user hiện tại',
            'data'    => new UserResource($user)
        ], 200);
    }
}
