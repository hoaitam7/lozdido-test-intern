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
use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Lozido API Service",
 *     version="1.0.0",
 *     description="Tài liệu API cho hệ thống Lozido."
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="API server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Nhập access token nhận được sau khi đăng nhập."
 * )
 *
 * @OA\Schema(
 *     schema="Householder",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Nguyễn Văn A"),
 *     @OA\Property(property="email", type="string", format="email", example="owner@example.com"),
 *     @OA\Property(property="phone", type="string", nullable=true, example="0901234567"),
 *     @OA\Property(property="status", type="string", example="Đang hoạt động"),
 *     @OA\Property(property="created_at", type="string", nullable=true, example="12/05/2026")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string", example="Email hoặc mật khẩu không chính xác.")
 * )
 *
 * @OA\Schema(
 *     schema="ValidationErrorResponse",
 *     type="object",
 *     @OA\Property(property="message", type="string", example="The given data was invalid."),
 *     @OA\Property(
 *         property="errors",
 *         type="object",
 *         example={"email": {"Email này đã được sử dụng."}, "password": {"Xác nhận mật khẩu không khớp."}}
 *     )
 * )
 */
class AuthController extends Controller
{
    protected $householderRepository;

    public function __construct(HouseholderRepositoryInterface $householderRepository)
    {
        $this->householderRepository = $householderRepository;
    }

    /**
     * @OA\Post(
     *     path="/api/register",
     *     tags={"Authentication"},
     *     summary="Đăng ký tài khoản chủ trọ",
     *     description="Tạo tài khoản chủ trọ mới. Email phải chưa tồn tại trong hệ thống.",
     *     operationId="registerHouseholder",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "password", "password_confirmation"},
     *             @OA\Property(property="name", type="string", maxLength=50, example="Nguyễn Văn A"),
     *             @OA\Property(property="email", type="string", format="email", example="owner@example.com"),
     *             @OA\Property(property="password", type="string", format="password", minLength=6, example="123456"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", minLength=6, example="123456"),
     *             @OA\Property(property="phone", type="string", nullable=true, pattern="^[0-9]{10,11}$", maxLength=20, example="0901234567")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Đăng ký thành công.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đăng ký thành công."),
     *             @OA\Property(property="data", ref="#/components/schemas/Householder")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Dữ liệu gửi lên không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")
     *     )
     * )
     */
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

    /**
     * @OA\Post(
     *     path="/api/login",
     *     tags={"Authentication"},
     *     summary="Đăng nhập tài khoản chủ trọ",
     *     description="Đăng nhập bằng email và mật khẩu để lấy access token.",
     *     operationId="loginHouseholder",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="owner@example.com"),
     *             @OA\Property(property="password", type="string", format="password", minLength=6, example="123456")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Đăng nhập thành công.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đăng nhập thành công."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="user", ref="#/components/schemas/Householder"),
     *                 @OA\Property(property="token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Email hoặc mật khẩu không chính xác.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Tài khoản đã bị khóa.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Dữ liệu gửi lên không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")
     *     )
     * )
     */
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
