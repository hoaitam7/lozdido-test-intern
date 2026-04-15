<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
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
        return [
            'name'     => 'required|string|max:50',
            'email'    => 'required|email|unique:householders,email',
            'password' => 'required|string|min:6|confirmed',
            'phone'    => 'nullable|string|max:20|regex:/^[0-9]{10,11}$/', //regex
        ];
    }
    public function messages()
    {
        return [
            'name.required'     => 'Tên là trường bắt buộc.',
            'email.required'    => 'Email là trường bắt buộc.',
            'email.email'       => 'Email không hợp lệ.',
            'email.unique'      => 'Email này đã được sử dụng.',
            'password.required' => 'Mật khẩu là trường bắt buộc.',
            'password.min'      => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ];
    }
}
