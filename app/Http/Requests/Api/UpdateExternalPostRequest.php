<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateExternalPostRequest extends FormRequest
{
    public const ALLOWED_FIELDS = [
        'type',
        'title',
        'content',
        'caption',
        'meta_description',
        'is_published',
        'image',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'             => ['sometimes', 'string', 'in:berita,pengumuman,prestasi,galeri'],
            'title'            => ['sometimes', 'required', 'string', 'max:255'],
            'content'          => ['sometimes', 'nullable', 'string'],
            'caption'          => ['sometimes', 'nullable', 'string'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:160'],
            'is_published'     => ['sometimes', 'boolean'],
            'image'            => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in'        => 'Nilai type tidak valid. Pilihan yang tersedia: berita, pengumuman, prestasi, galeri.',
            'title.required' => 'Field title tidak boleh kosong.',
            'title.max'      => 'Field title maksimal 255 karakter.',
            'image.image'    => 'File image harus berupa gambar yang valid.',
            'image.mimes'    => 'Format gambar yang didukung: jpg, jpeg, png, webp.',
            'image.max'      => 'Ukuran maksimal gambar adalah 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasAny = false;
                foreach (self::ALLOWED_FIELDS as $field) {
                    if ($this->exists($field) || $this->hasFile($field)) {
                        $hasAny = true;
                        break;
                    }
                }

                if (!$hasAny) {
                    $validator->errors()->add(
                        'payload',
                        'Minimal satu field (title, content/caption, image, meta_description, atau is_published) harus dikirim untuk diperbarui.'
                    );
                }

                if ($this->exists('title') && trim((string) $this->input('title', '')) === '') {
                    $validator->errors()->add('title', 'Field title tidak boleh hanya spasi kosong.');
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Validasi gagal. Periksa kembali data yang dikirim.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}

