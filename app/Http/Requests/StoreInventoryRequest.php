<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreInventoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'product_id'    => 'required|integer|unique:inventories,product_id',
            'stock'         => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.unique' => 'Inventory untuk produk ini sudah ada.',
            'stock.min'         => 'Stok tidak boleh negatif.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Validasi gagal',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
