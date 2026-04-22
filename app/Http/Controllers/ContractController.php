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
     * @param  \App\Repositories\Interfaces\ContractRepositoryInterface  $contractRepository Repository xu ly nghiep vu hop dong.
     */
    public function __construct(ContractRepositoryInterface $contractRepository)
    {
        $this->contractRepository = $contractRepository;
    }

    /**
     * Lay danh sach hop dong cua chu nha dang dang nhap.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $contracts = $this->contractRepository->getAll($request->user()->id);

        return $this->sendResponse(
            ContractResource::collection($contracts),
            'Lay danh sach hop dong thanh cong.'
        );
    }

    /**
     * Lay chi tiet hop dong theo ID.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $id)
    {
        $contract = $this->contractRepository->findById((int) $id, $request->user()->id);

        if (!$contract) {
            return $this->sendError('Khong tim thay hop dong.', [], 404);
        }

        return $this->sendResponse(
            new ContractResource($contract),
            'Lay chi tiet hop dong thanh cong.'
        );
    }

    /**
     * Tao hop dong moi va gan khach thue cho hop dong.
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
            'Tao hop dong thanh cong.',
            201
        );
    }

    /**
     * Ket thuc hop dong dang active.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int|string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function end(Request $request, $id)
    {
        $contract = $this->contractRepository->end((int) $id, $request->user()->id);

        if (!$contract) {
            return $this->sendError('Khong tim thay hop dong hoac hop dong da ket thuc.', [], 404);
        }

        return $this->sendResponse(
            new ContractResource($contract),
            'Ket thuc hop dong thanh cong.'
        );
    }
}
