<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Room;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContractRequest extends FormRequest
{
    protected $originalStartDate;

    protected $originalEndDate;

    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $this->originalStartDate = $this->input('start_date');
        $this->originalEndDate = $this->input('end_date');

        $this->merge([
            'start_date' => $this->normalizeVietnameseDate($this->originalStartDate),
            'end_date' => $this->normalizeVietnameseDate($this->originalEndDate),
        ]);
    }

    /**
     * Rule validate cho API tạo hợp đồng.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $customerRepository = app(CustomerRepositoryInterface::class);

        return [
            'room_id' => [
                'required',
                Rule::exists('rooms', 'id')->where(function ($query) {
                    $query->where('householder_id', $this->user()->id)
                        ->where('status', '!=', Room::STATUS_DELETED);
                }),
            ],
            'customer' => ['required', 'array'],
            'customer.name' => 'required|string|max:100',
            'customer.phone' => [
                'required',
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
            'customer.email' => [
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
            'customer.id_card' => [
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
            'customer.address' => 'nullable|string',
            'customer.notes' => 'nullable|string',
            'customer.status' => ['nullable', Rule::in([
                Customer::STATUS_ACTIVE,
                Customer::STATUS_INACTIVE,
            ])],
            'grant_smart_lock_access' => 'nullable|boolean',
            'grant_access_ekey' => 'nullable|boolean',
            'grant_access_card' => 'nullable|boolean',
            'grant_access_passcode' => 'nullable|boolean',
            'credential_number' => 'nullable|string|max:100',
            'start_date' => [
                'required',
                'date',
                function ($attribute, $value, $fail) {
                    if (!$this->isVietnameseDateFormat($this->originalStartDate)) {
                        $fail('Ngày bắt đầu hợp đồng phải theo định dạng dd/mm/yyyy.');
                    }
                },
            ],
            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
                function ($attribute, $value, $fail) {
                    if (!$this->isVietnameseDateFormat($this->originalEndDate)) {
                        $fail('Ngày kết thúc hợp đồng phải theo định dạng dd/mm/yyyy.');
                    }
                },
            ],
            'deposit' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'monthly_rent' => 'required|numeric|min:0',
            'status' => ['nullable', Rule::in([
                Contract::STATUS_ACTIVE,
                Contract::STATUS_INACTIVE,
            ])],
        ];
    }

    public function messages()
    {
        return [
            'room_id.required' => 'Vui lòng chọn phòng.',
            'room_id.exists' => 'Phòng không tồn tại, đã bị xóa hoặc không thuộc quyền quản lý của bạn.',
            'customer.required' => 'Vui lòng nhập thông tin khách thuê chính.',
            'customer.array' => 'Thông tin khách thuê chính không hợp lệ.',
            'customer.name.required' => 'Vui lòng nhập tên khách thuê chính.',
            'customer.name.max' => 'Tên khách thuê chính không được vượt quá 100 ký tự.',
            'customer.phone.regex' => 'Số điện thoại khách thuê không đúng định dạng.',
            'customer.phone.required' => 'Vui lòng nhập số điện thoại khách thuê.',
            'customer.email.email' => 'Email khách thuê không đúng định dạng.',
            'start_date.required' => 'Vui lòng nhập ngày bắt đầu hợp đồng.',
            'start_date.date' => 'Ngày bắt đầu hợp đồng không đúng định dạng.',
            'end_date.required' => 'Vui lòng nhập ngày kết thúc hợp đồng.',
            'end_date.date' => 'Ngày kết thúc hợp đồng không đúng định dạng.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            'deposit.numeric' => 'Tiền cọc phải là số.',
            'deposit.min' => 'Tiền cọc không được nhỏ hơn 0.',
            'price.numeric' => 'Giá hợp đồng phải là số.',
            'price.min' => 'Giá hợp đồng không được nhỏ hơn 0.',
            'monthly_rent.required' => 'Vui lòng nhập tiền thuê hàng tháng.',
            'monthly_rent.numeric' => 'Tiền thuê hàng tháng phải là số.',
            'monthly_rent.min' => 'Tiền thuê hàng tháng không được nhỏ hơn 0.',
            'status.in' => 'Trạng thái hợp đồng không hợp lệ.',
        ];
    }

    public function withValidator(Validator $validator)
    {
        $validator->after(function (Validator $validator) {
            $grantSmartLockAccess = filter_var(
                $this->input('grant_smart_lock_access', true),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($grantSmartLockAccess === false) {
                return;
            }

            if ($this->boolean('grant_access_card') && blank($this->input('credential_number'))) {
                $validator->errors()->add(
                    'credential_number',
                    'Vui lòng nhập credential_number khi cấp quyền thẻ từ.'
                );
            }
        });
    }

    protected function normalizeVietnameseDate($value)
    {
        if (!$this->isVietnameseDateFormat($value)) {
            return $value;
        }

        return Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
    }

    protected function isVietnameseDateFormat($value)
    {
        if (!is_string($value)) {
            return false;
        }

        try {
            $date = Carbon::createFromFormat('d/m/Y', $value);
        } catch (\Exception $exception) {
            return false;
        }

        return $date !== false && $date->format('d/m/Y') === $value;
    }
}
