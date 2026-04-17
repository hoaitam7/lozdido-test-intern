<?php

namespace App\Http\Requests;

use App\Models\Block;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlockRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:100',
            'address' => 'nullable|string',
            'description' => 'nullable|string',
            'status' => ['nullable', Rule::in([
                Block::STATUS_ACTIVE,
                Block::STATUS_INACTIVE,
            ])],
        ];
    }
}
