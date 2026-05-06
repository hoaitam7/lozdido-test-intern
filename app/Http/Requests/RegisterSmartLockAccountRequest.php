<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterSmartLockAccountRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'username' => 'required|string|max:255',
            'password' => 'required|string|min:6|max:255',
        ];
    }

    public function messages()
    {
        return [
            'username.required' => 'Tên tài khoản TTLock là trường bắt buộc.',
            'username.string' => 'Tên tài khoản TTLock phải là chuỗi ký tự.',
            'username.max' => 'Tên tài khoản TTLock không được vượt quá 255 ký tự.',
            'password.required' => 'Mật khẩu TTLock là trường bắt buộc.',
            'password.string' => 'Mật khẩu TTLock phải là chuỗi ký tự.',
            'password.min' => 'Mật khẩu TTLock phải có ít nhất 6 ký tự.',
            'password.max' => 'Mật khẩu TTLock không được vượt quá 255 ký tự.',
        ];
    }

    public function credentials(?string $username = null): array
    {
        return [
            'username' => $username ?? $this->input('username'),
            'password' => $this->input('password'),
        ];
    }

    public function password(): string
    {
        return $this->input('password');
    }
}
