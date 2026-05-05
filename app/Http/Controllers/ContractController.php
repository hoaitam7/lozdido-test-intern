<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractRequest;
use App\Http\Resources\ContractResource;
use App\Repositories\Interfaces\ContractRepositoryInterface;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    protected $contractRepository;

    /**
     * @param  \App\Repositories\Interfaces\ContractRepositoryInterface  $contractRepository Repository xử lý nghiệp vụ hợp đồng.
     */
    public function __construct(ContractRepositoryInterface $contractRepository)
    {
        $this->contractRepository = $contractRepository;
    }

    /**
     * Lấy danh sách hợp đồng của chủ nhà đang đăng nhập.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $contracts = $this->contractRepository->getAll($request->user()->id);

        if ($contracts->isEmpty()) {
            return $this->sendResponse(
                null,
                'Chưa có hợp đồng nào.'
            );
        }

        return $this->sendResponse(
            ContractResource::collection($contracts),
            'Lấy danh sách hợp đồng thành công.'
        );
    }

    /**
     * Lấy chi tiết hợp đồng theo ID.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $id)
    {
        $contract = $this->contractRepository->findById((int) $id, $request->user()->id);

        if (!$contract) {
            return $this->sendError('Không tìm thấy hợp đồng.', [], 404);
        }

        return $this->sendResponse(
            new ContractResource($contract),
            'Lấy chi tiết hợp đồng thành công.'
        );
    }

    /**
     * Tạo hợp đồng mới và gán khách thuê cho hợp đồng.
     *
     * @param  \App\Http\Requests\StoreContractRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreContractRequest $request)
    {
        $data = $request->validated();

        $contract = $this->contractRepository->create(
            $data,
            $request->user()->id
        );

        return $this->sendResponse(
            new ContractResource($contract),
            'Tạo hợp đồng thành công.',
            201
        );
    }

    /**
     * Kết thúc hợp đồng đang active.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function end(Request $request, $id)
    {
        $contract = $this->contractRepository->end((int) $id, $request->user()->id);

        if (!$contract) {
            return $this->sendError('Không tìm thấy hợp đồng hoặc hợp đồng đã kết thúc.', [], 404);
        }

        return $this->sendResponse(
            new ContractResource($contract),
            'Kết thúc hợp đồng thành công.'
        );
    }
}
