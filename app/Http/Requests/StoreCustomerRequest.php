<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\Room;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    protected function prepareForValidation()
    {
        if ($this->route('roomId') && !$this->has('room_id')) {
            $this->merge([
                'room_id' => (int) $this->route('roomId'),
            ]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $roomRepository = app(RoomRepositoryInterface::class);
        $customerRepository = app(CustomerRepositoryInterface::class);

        return [
            'room_id' => [
                'required',
                function ($attribute, $value, $fail) use ($roomRepository) {
                    if (!$roomRepository->existsActiveForHouseholder((int) $value, $this->user()->id)) {
                        $fail('Phòng không tồn tại hoặc không thuộc quyền quản lý của bạn.');
                    }
                },
            ],
            'name' => 'required|string|max:100',
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^0\d{9,10}$/',
                function ($attribute, $value, $fail) use ($customerRepository) {
                    $roomId = (int) $this->input('room_id');

                    if ($roomId && !$customerRepository->isPhoneAvailableInRoom($value, $roomId)) {
                        $fail('Số điện thoại đã tồn tại trong phòng này.');
                    }
                },
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($customerRepository) {
                    $roomId = (int) $this->input('room_id');

                    if ($roomId && !$customerRepository->isEmailAvailableInRoom($value, $roomId)) {
                        $fail('Email đã tồn tại trong phòng này.');
                    }
                },
            ],
            'id_card' => [
                'nullable',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($customerRepository) {
                    $roomId = (int) $this->input('room_id');

                    if ($roomId && !$customerRepository->isIdCardAvailableInRoom($value, $roomId)) {
                        $fail('Số CCCD/CMND đã tồn tại trong phòng này.');
                    }
                },
            ],
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'grant_smart_lock_access' => 'nullable|boolean',
            'status' => ['nullable', Rule::in([
                Customer::STATUS_ACTIVE,
                Customer::STATUS_INACTIVE,
            ])],
        ];
    }
}
