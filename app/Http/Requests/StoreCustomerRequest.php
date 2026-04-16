<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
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
        // return [
        //     'name'    => 'required|string|max:100',
        //     'phone' => [
        //         'required',
        //         'regex:/^0\d{9,10}$/',
        //         'unique:customers,phone'
        //     ],
        //     'room_id' => [
        //         'required',
        //         Rule::exists('rooms', 'id')->where(function ($query) {
        //             $query->where('status', Room::STATUS_AVAILABLE, Room::STATUS_OCCUPIED, Room::STATUS_MAINTENANCE);
        //         }),
        //     ],
        // ];
    }
}
