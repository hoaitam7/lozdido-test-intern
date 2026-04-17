<?php

namespace App\Http\Requests;

use App\Models\Block;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManyRoomsRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'block_id' => [
                'required',
                Rule::exists('blocks', 'id')->where(function ($query) {
                    $query->where('householder_id', $this->user()->id)
                        ->where('status', '!=', Block::STATUS_DELETED);
                }),
            ],
            'rooms' => 'required|array|min:1',
            'rooms.*.room_number' => [
                'required',
                'string',
                'max:20',
                'distinct',
                Rule::unique('rooms', 'room_number')->where(function ($query) {
                    $query->where('block_id', $this->input('block_id'))
                        ->where('status', '!=', Room::STATUS_DELETED);
                }),
            ],
            'rooms.*.floor' => 'nullable|integer|min:0',
            'rooms.*.area' => 'nullable|numeric|min:0',
            'rooms.*.price' => 'nullable|numeric|min:0',
            'rooms.*.status' => ['nullable', Rule::in([
                Room::STATUS_AVAILABLE,
                Room::STATUS_MAINTENANCE,
                Room::STATUS_OCCUPIED,
            ])],
            'rooms.*.limit' => 'nullable|integer|min:1',
        ];
    }
}
