<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $customerRepository = app(CustomerRepositoryInterface::class);
        $customerId = (int) $this->route('id');
        $roomId = $customerRepository->findCustomerRoomId($customerId, $this->user()->id);

        return [
            'name' => 'sometimes|required|string|max:100',
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^0\d{9,10}$/',
                function ($attribute, $value, $fail) use ($customerRepository, $roomId, $customerId) {
                    if ($roomId && !$customerRepository->isPhoneAvailableInRoom($value, $roomId, $customerId)) {
                        $fail('Số điện thoại đã tồn tại trong phòng này.');
                    }
                },
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($customerRepository, $roomId, $customerId) {
                    if ($roomId && !$customerRepository->isEmailAvailableInRoom($value, $roomId, $customerId)) {
                        $fail('Email đã tồn tại trong phòng này.');
                    }
                },
            ],
            'id_card' => [
                'nullable',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($customerRepository, $roomId, $customerId) {
                    if ($roomId && !$customerRepository->isIdCardAvailableInRoom($value, $roomId, $customerId)) {
                        $fail('Số CCCD/CMND đã tồn tại trong phòng này.');
                    }
                },
            ],
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => ['sometimes', 'required', Rule::in([
                Customer::STATUS_ACTIVE,
                Customer::STATUS_INACTIVE,
            ])],
        ];
    }
}
