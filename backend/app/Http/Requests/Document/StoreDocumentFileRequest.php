<?php

namespace App\Http\Requests\Document;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('document'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Berkas wajib dipilih.',
            'file.mimes' => 'Berkas harus berformat JPG, PNG, atau PDF.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            'file.uploaded' => 'Berkas gagal diunggah. Periksa ukuran berkas.',
        ];
    }
}