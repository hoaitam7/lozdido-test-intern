<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $customerId = (int) $this->route('id');
        $customer = Customer::find($customerId);
        $roomId = $customer ? $customer->room_id : null;

        return [
            'name' => 'sometimes|required|string|max:100',
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^0\d{9,10}$/',
                Rule::unique('customers', 'phone')
                    ->ignore($customerId)
                    ->where(function ($query) use ($roomId) {
                        $query->where('room_id', $roomId)
                            ->where('status', '!=', Customer::STATUS_DELETED);
                    }),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')
                    ->ignore($customerId)
                    ->where(function ($query) use ($roomId) {
                        $query->where('room_id', $roomId)
                            ->where('status', '!=', Customer::STATUS_DELETED);
                    }),
            ],
            'id_card' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers', 'id_card')
                    ->ignore($customerId)
                    ->where(function ($query) use ($roomId) {
                        $query->where('room_id', $roomId)
                            ->where('status', '!=', Customer::STATUS_DELETED);
                    }),
            ],
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => ['sometimes', 'required', Rule::in([
                Customer::STATUS_ACTIVE,
                Customer::STATUS_INACTIVE,
            ])],
        ];
    }
}
