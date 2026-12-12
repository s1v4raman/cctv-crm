<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isOffice();
    }

    public function rules(): array
    {
        return [
            'supplier_id'              => ['required', 'exists:suppliers,id'],
            'order_date'               => ['required', 'date'],
            'expected_delivery_date'   => ['nullable', 'date'],
            'due_date'                 => ['nullable', 'date'],
            'place_of_supply'          => ['nullable', 'string', 'max:120'],
            'tax_percent'              => ['nullable', 'numeric', 'min:0', 'max:100'],
            'shipping_cost'            => ['nullable', 'numeric', 'min:0'],
            'round_off'                => ['nullable', 'numeric', 'min:-10', 'max:10'],
            'amount_paid'              => ['nullable', 'numeric', 'min:0'],
            'status'                   => ['nullable', 'string', 'in:draft,pending_approval,approved,ordered'],
            'notes'                    => ['nullable', 'string'],
            'terms_and_conditions'     => ['nullable', 'string'],
            'items'                    => ['required', 'array', 'min:1'],
            'items.*.product_id'       => ['nullable', 'exists:products,id'],
            'items.*.item_name'        => ['required', 'string', 'max:255'],
            'items.*.sku'              => ['nullable', 'string', 'max:100'],
            'items.*.hsn_code'         => ['nullable', 'string', 'max:20'],
            'items.*.unit_cost'        => ['required', 'numeric', 'min:0'],
            'items.*.rate_incl_tax'    => ['nullable', 'numeric', 'min:0'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1'],
            'items.*.unit'             => ['nullable', 'string', 'max:30'],
            'items.*.tax_rate'         => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
