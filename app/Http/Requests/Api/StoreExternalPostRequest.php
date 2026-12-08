<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;

class StoreExternalPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = $this->input('type');

        $rules = [
            'type'             => ['required', 'string', 'in:berita,pengumuman,prestasi,galeri'],
            'title'            => ['required', 'string', 'max:255'],
            'content'          => ['nullable', 'string'],
            'caption'          => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:160'],
        ];

        if ($type === 'galeri') {
            $rules['content'][] = 'max:1000';
            $rules['caption'][] = 'max:1000';

            if (is_array($this->file('image'))) {
                $rules['image']   = ['nullable', 'array', 'max:20'];
                $rules['image.*'] = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
            } else {
                $rules['image'] = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
            }

            $rules['images']   = ['nullable', 'array', 'max:20'];
            $rules['images.*'] = ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
        } else {
            $rules['image'] = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'type.required'   => 'Field type wajib diisi (berita, pengumuman, prestasi, atau galeri).',
            'type.in'         => 'Nilai type tidak valid. Pilihan yang tersedia: berita, pengumuman, prestasi, galeri.',
            'title.required'  => 'Field title wajib diisi.',
            'title.max'       => 'Field title maksimal 255 karakter.',
            'image.image'     => 'File image harus berupa gambar yang valid.',
            'image.mimes'     => 'Format gambar yang didukung: jpg, jpeg, png, webp.',
            'image.max'       => 'Ukuran maksimal setiap gambar adalah 10 MB.',
            'image.*.image'   => 'Setiap file pada image[] harus berupa gambar yang valid.',
            'image.*.mimes'   => 'Format gambar yang didukung: jpg, jpeg, png, webp.',
            'image.*.max'     => 'Ukuran maksimal setiap gambar adalah 10 MB.',
            'images.*.image'  => 'Setiap file pada images[] harus berupa gambar yang valid.',
            'images.*.mimes'  => 'Format gambar yang didukung: jpg, jpeg, png, webp.',
            'images.*.max'    => 'Ukuran maksimal setiap gambar adalah 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = $this->input('type');

                if (in_array($type, ['berita', 'pengumuman', 'prestasi'], true)) {
                    $body = trim((string) ($this->input('content') ?? $this->input('caption') ?? ''));
                    if ($body === '') {
                        $validator->errors()->add(
                            'content',
                            'Field content atau caption wajib diisi untuk tipe ' . $type . '.'
                        );
                    }
                }

                if ($type === 'galeri') {
                    $files = $this->uploadedGalleryImages();
                    if (count($files) === 0) {
                        $validator->errors()->add(
                            'image',
                            'Minimal 1 file gambar (field image atau images[]) wajib diunggah untuk tipe galeri.'
                        );
                    }
                }
            },
        ];
    }

    /**
     * Kumpulkan semua file gambar galeri dari field `image`, `image[]`, dan/atau `images[]`.
     *
     * @return list<UploadedFile>
     */
    public function uploadedGalleryImages(): array
    {
        $files = [];

        $imageField = $this->file('image');
        if ($imageField instanceof UploadedFile) {
            $files[] = $imageField;
        } elseif (is_array($imageField)) {
            foreach ($imageField as $item) {
                if ($item instanceof UploadedFile) {
                    $files[] = $item;
                }
            }
        }

        $imagesField = $this->file('images');
        if ($imagesField instanceof UploadedFile) {
            $files[] = $imagesField;
        } elseif (is_array($imagesField)) {
            foreach ($imagesField as $item) {
                if ($item instanceof UploadedFile) {
                    $files[] = $item;
                }
            }
        }

        return $files;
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

