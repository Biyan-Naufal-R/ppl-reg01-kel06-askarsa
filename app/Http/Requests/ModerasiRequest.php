<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModerasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
            'konfirmasi' => ['required', 'accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'alasan.min' => 'Alasan moderasi minimal 10 karakter.',
            'konfirmasi.accepted' => 'Anda harus mengonfirmasi tindakan moderasi.',
        ];
    }
}
