<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabelInventoryMovementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, \Illuminate\Contracts\Validation\ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'label_item_id' => ['required', 'integer', 'exists:label_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'roll_count' => ['nullable', 'integer', 'min:1'],
            'work_order_id' => ['nullable', 'integer', Rule::exists('label_work_orders', 'id')->where('status', 'open')],
            'direction' => ['nullable', 'string', Rule::in(['increase', 'decrease'])],
            'reason' => ['nullable', 'string', Rule::in(['cycle_count', 'waste', 'damage', 'correction', 'other'])],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
