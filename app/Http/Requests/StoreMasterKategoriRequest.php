<?php

namespace App\Http\Requests;

use App\Models\MasterKategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'grup' => ['required', 'string', Rule::in(array_keys(MasterKategori::grupList()))],
            'kode' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9][a-z0-9\-_ ]*$/i',
                Rule::unique('master_kategoris', 'kode')->where('grup', $this->input('grup')),
            ],
            'label' => ['required', 'string', 'max:120'],
            'warna' => ['nullable', 'string', 'max:120'],
        ];
    }
}
