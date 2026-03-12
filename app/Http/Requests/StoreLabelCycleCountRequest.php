<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabelCycleCountRequest extends FormRequest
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
            'counted_quantity' => ['required', 'integer', 'min:0'],
            'roll_count' => ['nullable', 'integer', 'min:1'],
            'work_order_id' => ['nullable', 'integer', Rule::exists('label_work_orders', 'id')->where('status', 'open')],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
