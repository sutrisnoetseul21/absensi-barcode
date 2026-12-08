<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateProfilVisiMisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'visi'     => ['required', 'string', 'max:2000'],
            'misi'     => ['required', 'array', 'min:1'],
            'misi.*'   => ['required', 'string', 'max:1000'],
            'tujuan'   => ['nullable', 'array'],
            'tujuan.*' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'visi.required'     => 'Field visi wajib diisi.',
            'visi.string'       => 'Field visi harus berupa teks.',
            'visi.max'          => 'Field visi maksimal 2000 karakter.',
            'misi.required'     => 'Field misi wajib diisi sebagai array minimal 1 butir.',
            'misi.array'        => 'Field misi harus berupa array string.',
            'misi.min'          => 'Field misi minimal berisi 1 butir.',
            'misi.*.required'   => 'Setiap butir misi tidak boleh kosong.',
            'misi.*.string'     => 'Setiap butir misi harus berupa teks.',
            'misi.*.max'        => 'Setiap butir misi maksimal 1000 karakter.',
            'tujuan.array'      => 'Field tujuan harus berupa array string.',
            'tujuan.*.required' => 'Setiap butir tujuan tidak boleh kosong.',
            'tujuan.*.string'   => 'Setiap butir tujuan harus berupa teks.',
            'tujuan.*.max'      => 'Setiap butir tujuan maksimal 1000 karakter.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (trim((string) $this->input('visi', '')) === '') {
                    $validator->errors()->add('visi', 'Field visi tidak boleh hanya spasi kosong.');
                }

                $misi = $this->input('misi');
                if (is_array($misi)) {
                    $nonEmpty = array_filter($misi, static fn ($item): bool => is_string($item) && trim($item) !== '');
                    if (count($nonEmpty) === 0) {
                        $validator->errors()->add('misi', 'Field misi minimal berisi 1 butir yang tidak kosong.');
                    }
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Validasi gagal. Periksa kembali data visi dan misi.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}

