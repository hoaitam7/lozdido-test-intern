<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Rule validate cho API tạo hợp đồng.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'room_id' => [
                'required',
                Rule::exists('rooms', 'id')->where(function ($query) {
                    $query->where('householder_id', $this->user()->id)
                        ->where('status', '!=', Room::STATUS_DELETED);
                }),
            ],
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where(function ($query) {
                    $query->where('room_id', $this->input('room_id'))
                        ->where('status', '!=', Customer::STATUS_DELETED);
                }),
            ],
            'customer_ids' => 'nullable|array|min:1',
            'customer_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('customers', 'id')->where(function ($query) {
                    $query->where('room_id', $this->input('room_id'))
                        ->where('status', '!=', Customer::STATUS_DELETED);
                }),
            ],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'deposit' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'monthly_rent' => 'required|numeric|min:0',
            'status' => ['nullable', Rule::in([
                Contract::STATUS_ACTIVE,
                Contract::STATUS_INACTIVE,
            ])],
        ];
    }

    /**
     * Thông báo validate tiếng Việt cho API tạo hợp đồng.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'room_id.required' => 'Vui lòng chọn phòng.',
            'room_id.exists' => 'Phòng không tồn tại, đã bị xóa hoặc không thuộc quyền quản lý của bạn.',

            'customer_id.required' => 'Vui lòng chọn khách thuê đứng tên hợp đồng.',
            'customer_id.exists' => 'Khách thuê đứng tên hợp đồng không tồn tại, đã bị xóa hoặc không thuộc phòng này.',

            'customer_ids.array' => 'Danh sách khách thuê phải là một mảng hợp lệ.',
            'customer_ids.min' => 'Danh sách khách thuê phải có ít nhất 1 người.',
            'customer_ids.*.integer' => 'Mỗi khách thuê trong danh sách phải là ID hợp lệ.',
            'customer_ids.*.distinct' => 'Danh sách khách thuê không được chứa giá trị trùng lặp.',
            'customer_ids.*.exists' => 'Một hoặc nhiều khách thuê không tồn tại, đã bị xóa hoặc không thuộc phòng này.',

            'start_date.required' => 'Vui lòng nhập ngày bắt đầu hợp đồng.',
            'start_date.date' => 'Ngày bắt đầu không đúng định dạng ngày.',

            'end_date.required' => 'Vui lòng nhập ngày kết thúc hợp đồng.',
            'end_date.date' => 'Ngày kết thúc không đúng định dạng ngày.',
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
}
