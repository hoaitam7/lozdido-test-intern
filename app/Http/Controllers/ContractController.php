<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractRequest;
use App\Http\Resources\ContractResource;
use App\Repositories\Interfaces\ContractRepositoryInterface;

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
     * Tạo hợp đồng mới & gán khách thuê cho hợp đồng.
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
}
