<?php

namespace App\Http\Requests;

use App\Models\Block;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlockRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'sometimes|required|string|max:100',
            'address' => 'nullable|string',
            'description' => 'nullable|string',
            'status' => ['sometimes', 'required', Rule::in([
                Block::STATUS_ACTIVE,
                Block::STATUS_INACTIVE,
            ])],
        ];
    }
}
