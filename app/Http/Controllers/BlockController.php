<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBlockRequest;
use App\Http\Requests\UpdateBlockRequest;
use App\Http\Resources\BlockResource;
use App\Repositories\Interfaces\BlockRepositoryInterface;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="Block",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="householder_id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Block A"),
 *     @OA\Property(property="address", type="string", nullable=true, example="123 Nguyễn Trãi, Quận 1, TP.HCM"),
 *     @OA\Property(property="description", type="string", nullable=true, example="Khu trọ gần trung tâm"),
 *     @OA\Property(property="status", type="string", enum={"active", "inactive"}, example="active"),
 *     @OA\Property(property="status_label", type="string", example="Đang hoạt động"),
 *     @OA\Property(property="rooms", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="devices", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="created_at", type="string", nullable=true, example="12/05/2026 09:30:00"),
 *     @OA\Property(property="updated_at", type="string", nullable=true, example="12/05/2026 09:30:00")
 * )
 *
 * @OA\Schema(
 *     schema="StoreBlockRequest",
 *     type="object",
 *     required={"name"},
 *     @OA\Property(property="name", type="string", maxLength=100, example="Block A"),
 *     @OA\Property(property="address", type="string", nullable=true, example="123 Nguyễn Trãi, Quận 1, TP.HCM"),
 *     @OA\Property(property="description", type="string", nullable=true, example="Khu trọ gần trung tâm"),
 *     @OA\Property(property="status", type="string", nullable=true, enum={"active", "inactive"}, example="active")
 * )
 *
 * @OA\Schema(
 *     schema="UpdateBlockRequest",
 *     type="object",
 *     @OA\Property(property="name", type="string", maxLength=100, example="Block A cập nhật"),
 *     @OA\Property(property="address", type="string", nullable=true, example="456 Lê Lợi, Quận 1, TP.HCM"),
 *     @OA\Property(property="description", type="string", nullable=true, example="Khu trọ đã cập nhật mô tả"),
 *     @OA\Property(property="status", type="string", enum={"active", "inactive"}, example="inactive")
 * )
 *
 * @OA\Schema(
 *     schema="BlockResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string", example="Lấy thông tin block thành công."),
 *     @OA\Property(property="data", ref="#/components/schemas/Block")
 * )
 *
 * @OA\Schema(
 *     schema="BlockListResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string", example="Lấy danh sách block thành công."),
 *     @OA\Property(
 *         property="data",
 *         type="array",
 *         @OA\Items(ref="#/components/schemas/Block")
 *     )
 * )
 */
class BlockController extends Controller
{
    protected $blockRepository;

    public function __construct(BlockRepositoryInterface $blockRepository)
    {
        $this->blockRepository = $blockRepository;
    }

    /**
     * @OA\Get(
     *     path="/api/blocks",
     *     tags={"Blocks"},
     *     summary="Lấy danh sách block",
     *     description="Lấy danh sách block thuộc tài khoản chủ trọ đang đăng nhập.",
     *     operationId="getBlocks",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lấy danh sách block thành công.",
     *         @OA\JsonContent(ref="#/components/schemas/BlockListResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function index(Request $request)
    {
        $blocks = $this->blockRepository->getAll($request->user()->id);

        if ($blocks->isEmpty()) {
            return $this->sendResponse(
                null,
                'Chưa có block nào.'
            );
        }

        return $this->sendResponse(
            BlockResource::collection($blocks),
            'Lấy danh sách block thành công.'
        );
    }

    /**
     * @OA\Post(
     *     path="/api/blocks",
     *     tags={"Blocks"},
     *     summary="Tạo block mới",
     *     description="Tạo block/khu trọ mới cho tài khoản chủ trọ đang đăng nhập.",
     *     operationId="createBlock",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/StoreBlockRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Tạo block thành công.",
     *         @OA\JsonContent(ref="#/components/schemas/BlockResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Dữ liệu gửi lên không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")
     *     )
     * )
     */
    public function store(StoreBlockRequest $request)
    {
        $block = $this->blockRepository->create(
            $request->validated(),
            $request->user()->id
        );

        return $this->sendResponse(
            new BlockResource($block),
            'Tạo block thành công.',
            201
        );
    }

    /**
     * @OA\Get(
     *     path="/api/blocks/{id}",
     *     tags={"Blocks"},
     *     summary="Lấy chi tiết block",
     *     description="Lấy thông tin chi tiết một block, bao gồm rooms và devices nếu repository load kèm.",
     *     operationId="getBlockDetail",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID của block.",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lấy thông tin block thành công.",
     *         @OA\JsonContent(ref="#/components/schemas/BlockResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Không tìm thấy block.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request, $id)
    {
        $block = $this->blockRepository->findByIdWithRoomsAndDevices((int) $id, $request->user()->id);

        if (!$block) {
            return $this->sendError('Không tìm thấy block.', [], 404);
        }

        return $this->sendResponse(new BlockResource($block));
    }

    /**
     * @OA\Put(
     *     path="/api/blocks/{id}",
     *     tags={"Blocks"},
     *     summary="Cập nhật block",
     *     description="Cập nhật thông tin block thuộc tài khoản chủ trọ đang đăng nhập.",
     *     operationId="updateBlock",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID của block.",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/UpdateBlockRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Cập nhật block thành công.",
     *         @OA\JsonContent(ref="#/components/schemas/BlockResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Không tìm thấy block để cập nhật.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Dữ liệu gửi lên không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ValidationErrorResponse")
     *     )
     * )
     */
    public function update(UpdateBlockRequest $request, $id)
    {
        $block = $this->blockRepository->update(
            (int) $id,
            $request->validated(),
            $request->user()->id
        );

        if (!$block) {
            return $this->sendError('Không tìm thấy block để cập nhật.', [], 404);
        }

        return $this->sendResponse(
            new BlockResource($block),
            'Cập nhật block thành công.'
        );
    }

    /**
     * @OA\Delete(
     *     path="/api/blocks/{id}",
     *     tags={"Blocks"},
     *     summary="Xóa block",
     *     description="Xóa mềm block thuộc tài khoản chủ trọ đang đăng nhập.",
     *     operationId="deleteBlock",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID của block.",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Xóa block thành công.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Xóa block thành công."),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"), example={})
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Không tìm thấy block để xóa.",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request, $id)
    {
        $deleted = $this->blockRepository->delete((int) $id, $request->user()->id);

        if (!$deleted) {
            return $this->sendError('Không tìm thấy block để xóa.', [], 404);
        }

        return $this->sendResponse([], 'Xóa block thành công.');
    }
}
