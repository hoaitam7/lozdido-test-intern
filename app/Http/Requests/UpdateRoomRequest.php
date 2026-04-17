<?php

namespace App\Http\Requests;

use App\Models\Block;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $roomId = (int) $this->route('id');
        $blockId = $this->input('block_id');

        if (!$blockId && $roomId) {
            $room = Room::find($roomId);
            $blockId = $room ? $room->block_id : null;
        }

        return [
            'block_id' => [
                'sometimes',
                'required',
                Rule::exists('blocks', 'id')->where(function ($query) {
                    $query->where('householder_id', $this->user()->id)
                        ->where('status', '!=', Block::STATUS_DELETED);
                }),
            ],
            'room_number' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('rooms', 'room_number')
                    ->ignore($roomId)
                    ->where(function ($query) use ($blockId) {
                        $query->where('block_id', $blockId)
                            ->where('status', '!=', Room::STATUS_DELETED);
                    }),
            ],
            'floor' => 'nullable|integer|min:0',
            'area' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'status' => ['sometimes', 'required', Rule::in([
                Room::STATUS_AVAILABLE,
                Room::STATUS_MAINTENANCE,
                Room::STATUS_OCCUPIED,
            ])],
            'limit' => 'nullable|integer|min:1',
        ];
    }
}
