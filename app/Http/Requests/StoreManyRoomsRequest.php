<?php

namespace App\Http\Requests;

use App\Models\Room;
use App\Repositories\Interfaces\BlockRepositoryInterface;
use App\Repositories\Interfaces\RoomRepositoryInterface;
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
        $blockRepository = app(BlockRepositoryInterface::class);
        $roomRepository = app(RoomRepositoryInterface::class);

        return [
            'block_id' => [
                'required',
                function ($attribute, $value, $fail) use ($blockRepository) {
                    if (!$blockRepository->existsActiveForHouseholder((int) $value, $this->user()->id)) {
                        $fail('Block không tồn tại hoặc không thuộc quyền quản lý của bạn.');
                    }
                },
            ],
            'rooms' => 'required|array|min:1',
            'rooms.*.room_number' => [
                'required',
                'string',
                'max:20',
                'distinct',
                function ($attribute, $value, $fail) use ($roomRepository) {
                    $blockId = (int) $this->input('block_id');

                    if ($blockId && !$roomRepository->isRoomNumberAvailable($blockId, (string) $value)) {
                        $fail('Số phòng đã tồn tại trong block này.');
                    }
                },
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
