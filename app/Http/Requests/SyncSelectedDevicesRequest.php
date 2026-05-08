<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncSelectedDevicesRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'lock_ids' => 'required|array|min:1',
            'lock_ids.*' => 'required|string|max:100|distinct',
        ];
    }

    public function messages()
    {
        return [
            'lock_ids.required' => 'Vui lòng chọn ít nhất một thiết bị để đồng bộ.',
            'lock_ids.array' => 'Danh sách thiết bị cần đồng bộ không hợp lệ.',
            'lock_ids.min' => 'Vui lòng chọn ít nhất một thiết bị để đồng bộ.',
            'lock_ids.*.required' => 'Thiếu mã lockId của thiết bị cần đồng bộ.',
            'lock_ids.*.string' => 'lockId của thiết bị phải là chuỗi ký tự.',
            'lock_ids.*.max' => 'lockId của thiết bị không được vượt quá 100 ký tự.',
            'lock_ids.*.distinct' => 'Danh sách thiết bị đồng bộ không được chứa lockId trùng nhau.',
        ];
    }
}
