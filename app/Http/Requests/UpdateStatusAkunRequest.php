<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusAkunRequest extends FormRequest
{
    public const ALASAN_NONAKTIF = [
        'Penipuan',
        'Informasi palsu',
        'Konten tidak pantas',
        'Pelecehan atau perilaku kasar',
        'Spam',
        'Pelanggaran ketentuan layanan',
        'Lainnya',
    ];

    public function authorize(): bool
    {
        $target = $this->route('user');

        if ($target instanceof \App\Models\User) {
            return (bool) $this->user()?->can('toggleAktif', $target);
        }

        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $menonaktifkan = ! $this->boolean('aktif');

        $rules = [
            'aktif' => ['required', 'boolean'],
            'konfirmasi' => ['required', 'accepted'],
        ];

        if ($menonaktifkan) {
            $rules['alasan'] = ['required', 'string', Rule::in(self::ALASAN_NONAKTIF)];
            $rules['keterangan'] = [
                Rule::requiredIf(fn () => $this->input('alasan') === 'Lainnya'),
                'nullable',
                'string',
                'min:10',
                'max:1000',
            ];
        } else {
            $rules['alasan'] = ['required', 'string', 'min:10', 'max:1000'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.in' => 'Alasan penonaktifan tidak valid.',
            'alasan.min' => 'Alasan pengaktifan minimal 10 karakter.',
            'keterangan.required' => 'Keterangan wajib diisi jika memilih Lainnya.',
            'keterangan.min' => 'Keterangan minimal 10 karakter.',
            'konfirmasi.required' => 'Konfirmasi tindakan wajib dicentang.',
            'konfirmasi.accepted' => 'Konfirmasi tindakan wajib dicentang.',
        ];
    }
}
