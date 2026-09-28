<?php

namespace App\Http\Requests\Document;

use Illuminate\Foundation\Http\FormRequest;

class RenewDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('renew', $this->route('document'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'expiry_date' => ['required', 'date_format:Y-m-d', 'after:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expiry_date.date_format' => 'Format tanggal berlaku harus YYYY-MM-DD.',
            'expiry_date.after' => 'Tanggal berlaku baru harus setelah hari ini.',
        ];
    }
}