<?php

namespace App\Http\Requests;

use App\Models\Laporan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStatusLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_keys(config('laporan.status', [])))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.transisi' => 'Transisi status tidak valid. Alur yang diizinkan: Menunggu Pemeriksaan → Sedang Ditinjau → Selesai.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $laporan = $this->route('laporan');
            $status = $this->input('status');

            if (! $laporan instanceof Laporan || ! is_string($status)) {
                return;
            }

            $sama = (string) $laporan->status === $status;
            if (! $sama && ! Laporan::transisiStatusValid((string) $laporan->status, $status)) {
                $validator->errors()->add('status', $this->messages()['status.transisi']);
            }
        });
    }
}
