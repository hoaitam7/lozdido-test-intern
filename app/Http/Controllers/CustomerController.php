<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    protected $customerRepository;

    public function __construct(CustomerRepositoryInterface $customerRepository)
    {
        $this->customerRepository = $customerRepository;
    }

    public function indexByRoom(Request $request, $roomId)
    {
        $customers = $this->customerRepository->getByRoom((int) $roomId, $request->user()->id);

        return $this->sendResponse(
            CustomerResource::collection($customers),
            'Lay danh sach khach thue thanh cong.'
        );
    }

    public function store(StoreCustomerRequest $request, $roomId = null)
    {
        $data = $request->validated();
        $data['room_id'] = $roomId ? (int) $roomId : (int) $data['room_id'];

        $customer = $this->customerRepository->create($data, $request->user()->id);

        return $this->sendResponse(
            new CustomerResource($customer),
            'Them khach thue thanh cong.',
            201
        );
    }

    public function show(Request $request, $id)
    {
        $customer = $this->customerRepository->findById((int) $id, $request->user()->id);

        if (!$customer) {
            return $this->sendError('Khong tim thay khach thue.', [], 404);
        }

        return $this->sendResponse(new CustomerResource($customer));
    }

    public function update(UpdateCustomerRequest $request, $id)
    {
        $customer = $this->customerRepository->update(
            (int) $id,
            $request->validated(),
            $request->user()->id
        );

        if (!$customer) {
            return $this->sendError('Khong tim thay khach thue de cap nhat.', [], 404);
        }

        return $this->sendResponse(
            new CustomerResource($customer),
            'Cap nhat khach thue thanh cong.'
        );
    }

    public function destroy(Request $request, $id)
    {
        $deleted = $this->customerRepository->delete((int) $id, $request->user()->id);

        if (!$deleted) {
            return $this->sendError('Khong tim thay khach thue de xoa.', [], 404);
        }

        return $this->sendResponse([], 'Xoa mem khach thue thanh cong.');
    }
}
