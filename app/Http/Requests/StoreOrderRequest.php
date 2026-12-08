<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('is_active', true),
            ],
            'estimated_completion_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.item_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'customer_id.exists' => 'Pelanggan tidak ditemukan atau sudah nonaktif.',
            'estimated_completion_at.after' => 'Estimasi selesai harus berada di waktu mendatang.',
            'items.required' => 'Tambahkan minimal satu item ke order.',
            'items.min' => 'Tambahkan minimal satu item ke order.',
            'items.max' => 'Satu order maksimal berisi 20 item.',
            'items.*.service_id.required' => 'Pilih layanan untuk setiap item.',
            'items.*.quantity.min' => 'Jumlah atau berat harus lebih dari nol.',
        ];
    }
}
