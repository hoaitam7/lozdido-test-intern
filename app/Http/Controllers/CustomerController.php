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

        if ($customers->isEmpty()) {
            return $this->sendResponse(
                null,
                'Chưa có khách thuê nào trong phòng này.'
            );
        }

        return $this->sendResponse(
            CustomerResource::collection($customers),
            'Lấy danh sách khách thuê thành công.'
        );
    }

    public function store(StoreCustomerRequest $request, $roomId = null)
    {
        $data = $request->validated();
        $data['room_id'] = $roomId ? (int) $roomId : (int) $data['room_id'];

        $customer = $this->customerRepository->create($data, $request->user()->id);

        return $this->sendResponse(
            new CustomerResource($customer),
            'Thêm khách thuê thành công.',
            201
        );
    }

    public function show(Request $request, $id)
    {
        $customer = $this->customerRepository->findById((int) $id, $request->user()->id);

        if (!$customer) {
            return $this->sendError('Không tìm thấy khách thuê.', [], 404);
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
            return $this->sendError('Không tìm thấy khách thuê để cập nhật.', [], 404);
        }

        return $this->sendResponse(
            new CustomerResource($customer),
            'Cập nhật khách thuê thành công.'
        );
    }

    public function destroy(Request $request, $id)
    {
        //id người đại diện hợp đồng mới
        $validated = $request->validate([
            'new_primary_customer_id' => 'nullable|integer|min:1',
        ]);

        $deleted = $this->customerRepository->delete(
            (int) $id,
            $request->user()->id,
            isset($validated['new_primary_customer_id']) ? (int) $validated['new_primary_customer_id'] : null
        );

        if (!$deleted) {
            return $this->sendError('Không tìm thấy khách thuê để xóa.', [], 404);
        }

        return $this->sendResponse([], 'Xóa mềm khách thuê thành công.');
    }
}
