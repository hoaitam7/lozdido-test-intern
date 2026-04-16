<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Resources\CustomerResource;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use App\Http\Requests\StoreCustomerRequest;

class CustomerController extends Controller
{
    // protected $customerRepository;

    // public function __construct(CustomerRepositoryInterface $customerRepository)
    // {
    //     $this->customerRepository = $customerRepository;
    // }
    // public function store(StoreCustomerRequest $request)
    // {
    //     $customer = $this->customerRepository->create($request->validated());
    //     if (!$customer) {
    //         return response()->json([
    //             'message' => 'Phòng đã được thuê hoặc không tồn tại.',
    //         ], 422);
    //     }
    //     return response()->json([
    //         'message' => 'Tạo khách hàng thành công',
    //         'data' => new CustomerResource($customer),
    //     ], 201);
    // }
}
