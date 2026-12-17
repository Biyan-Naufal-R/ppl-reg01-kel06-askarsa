<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreLamaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cv' => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $value->isValid()) {
                        return;
                    }

                    $path = $value->getRealPath();
                    if ($path === false || $path === '' || ! is_readable($path)) {
                        $fail('Berkas CV tidak dapat dibaca.');

                        return;
                    }

                    $handle = fopen($path, 'rb');
                    $header = $handle ? fread($handle, 5) : false;
                    if (is_resource($handle)) {
                        fclose($handle);
                    }

                    if ($header !== '%PDF-') {
                        $fail('Berkas harus berupa PDF yang valid.');
                    }
                },
            ],
            'pesan' => ['nullable', 'string', 'max:2000'],
            'user_id' => ['prohibited'],
            'lowongan_id' => ['prohibited'],
            'nama_pelamar' => ['prohibited'],
            'email_pelamar' => ['prohibited'],
            'status' => ['prohibited'],
            'cv_path' => ['prohibited'],
            'cv_nama' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cv.required' => 'CV / portofolio wajib diunggah.',
            'cv.file' => 'CV / portofolio harus berupa berkas yang valid.',
            'cv.mimes' => 'Berkas harus berformat PDF.',
            'cv.mimetypes' => 'Berkas harus berformat PDF.',
            'cv.max' => 'Ukuran berkas melebihi 5 MB.',
            'pesan.max' => 'Pesan pengantar maksimal 2000 karakter.',
            '*.prohibited' => 'Data ini tidak boleh dikirim.',
        ];
    }
}
