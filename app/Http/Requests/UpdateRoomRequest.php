<?php

namespace App\Http\Requests;

use App\Models\Room;
use App\Repositories\Interfaces\BlockRepositoryInterface;
use App\Repositories\Interfaces\RoomRepositoryInterface;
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
        $blockRepository = app(BlockRepositoryInterface::class);
        $roomRepository = app(RoomRepositoryInterface::class);
        $roomId = (int) $this->route('id');
        $blockId = $this->input('block_id');

        if (!$blockId && $roomId) {
            $blockId = $roomRepository->findRoomBlockId($roomId, $this->user()->id);
        }

        return [
            'block_id' => [
                'sometimes',
                'required',
                function ($attribute, $value, $fail) use ($blockRepository) {
                    if (!$blockRepository->existsActiveForHouseholder((int) $value, $this->user()->id)) {
                        $fail('Block không tồn tại hoặc không thuộc quyền quản lý của bạn.');
                    }
                },
            ],
            'room_number' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) use ($roomRepository, $blockId, $roomId) {
                    if ($blockId && !$roomRepository->isRoomNumberAvailable((int) $blockId, (string) $value, $roomId)) {
                        $fail('Số phòng đã tồn tại trong block này.');
                    }
                },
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
