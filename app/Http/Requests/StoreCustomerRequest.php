<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    protected function prepareForValidation()
    {
        if ($this->route('roomId') && !$this->has('room_id')) {
            $this->merge([
                'room_id' => (int) $this->route('roomId'),
            ]);
        }
    }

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
            'room_id' => [
                'required',
                Rule::exists('rooms', 'id')->where(function ($query) {
                    $query->where('householder_id', $this->user()->id)
                        ->where('status', '!=', Room::STATUS_DELETED);
                }),
            ],
            'name' => 'required|string|max:100',
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^0\d{9,10}$/',
                Rule::unique('customers', 'phone')->where(function ($query) {
                    $query->where('room_id', $this->input('room_id'))
                        ->where('status', '!=', Customer::STATUS_DELETED);
                }),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->where(function ($query) {
                    $query->where('room_id', $this->input('room_id'))
                        ->where('status', '!=', Customer::STATUS_DELETED);
                }),
            ],
            'id_card' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers', 'id_card')->where(function ($query) {
                    $query->where('room_id', $this->input('room_id'))
                        ->where('status', '!=', Customer::STATUS_DELETED);
                }),
            ],
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => ['nullable', Rule::in([
                Customer::STATUS_ACTIVE,
                Customer::STATUS_INACTIVE,
            ])],
        ];
    }
}
