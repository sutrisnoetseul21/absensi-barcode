<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateProfilPengaturanRequest extends FormRequest
{
    public const ALLOWED_FIELDS = [
        'nama_kepala_sekolah',
        'sambutan',
        'sambutan_kepsek',
        'kutipan_kepsek',
        'profil_singkat',
        'visi',
        'misi',
        'tujuan',
        'running_text',
        'running_text_speed',
        'running_text_speed_mobile',
        'link_youtube',
        'link_tiktok',
        'link_ig',
        'link_fb',
        'stat_tenaga_kependidikan',
        'posisi_foto_kepsek',
        'hero_image',
        'foto_kepsek',
        'struktur_organisasi',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_kepala_sekolah'      => ['sometimes', 'nullable', 'string', 'max:255'],
            'sambutan'                 => ['sometimes', 'nullable', 'string', 'max:65535'],
            'sambutan_kepsek'          => ['sometimes', 'nullable', 'string', 'max:65535'],
            'kutipan_kepsek'           => ['sometimes', 'nullable', 'string', 'max:1000'],
            'profil_singkat'           => ['sometimes', 'nullable', 'string', 'max:65535'],
            'visi'                     => ['sometimes', 'nullable', 'string', 'max:2000'],
            'misi'                     => ['sometimes', 'nullable', 'array'],
            'misi.*'                   => ['required', 'string', 'max:1000'],
            'tujuan'                   => ['sometimes', 'nullable', 'array'],
            'tujuan.*'                 => ['required', 'string', 'max:1000'],
            'running_text'              => ['sometimes', 'nullable', 'string', 'max:65535'],
            'running_text_speed'        => ['sometimes', 'nullable', 'integer', 'min:5', 'max:180'],
            'running_text_speed_mobile' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:180'],
            'link_youtube'              => ['sometimes', 'nullable', 'url', 'max:500'],
            'link_tiktok'              => ['sometimes', 'nullable', 'url', 'max:500'],
            'link_ig'                  => ['sometimes', 'nullable', 'url', 'max:500'],
            'link_fb'                  => ['sometimes', 'nullable', 'url', 'max:500'],
            'stat_tenaga_kependidikan' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'posisi_foto_kepsek'       => ['sometimes', 'nullable', 'string', 'max:50'],
            'hero_image'               => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'foto_kepsek'              => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'struktur_organisasi'      => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'link_youtube.url'          => 'Format URL link_youtube tidak valid.',
            'link_tiktok.url'           => 'Format URL link_tiktok tidak valid.',
            'link_ig.url'               => 'Format URL link_ig tidak valid.',
            'link_fb.url'               => 'Format URL link_fb tidak valid.',
            'stat_tenaga_kependidikan.integer' => 'stat_tenaga_kependidikan harus berupa angka bulat.',
            'running_text_speed.integer'        => 'running_text_speed harus berupa angka bulat (detik).',
            'running_text_speed.min'            => 'running_text_speed minimal 5 detik.',
            'running_text_speed.max'            => 'running_text_speed maksimal 180 detik.',
            'running_text_speed_mobile.integer' => 'running_text_speed_mobile harus berupa angka bulat (detik).',
            'running_text_speed_mobile.min'     => 'running_text_speed_mobile minimal 5 detik.',
            'running_text_speed_mobile.max'     => 'running_text_speed_mobile maksimal 180 detik.',
            'hero_image.image'          => 'File hero_image harus berupa gambar yang valid.',
            'hero_image.max'            => 'Ukuran maksimal hero_image adalah 10 MB.',
            'foto_kepsek.image'         => 'File foto_kepsek harus berupa gambar yang valid.',
            'foto_kepsek.max'           => 'Ukuran maksimal foto_kepsek adalah 10 MB.',
            'struktur_organisasi.image' => 'File struktur_organisasi harus berupa gambar yang valid.',
            'struktur_organisasi.max'   => 'Ukuran maksimal struktur_organisasi adalah 10 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasAnyField = false;

                foreach (self::ALLOWED_FIELDS as $field) {
                    if ($this->exists($field) || $this->hasFile($field)) {
                        $hasAnyField = true;
                        break;
                    }
                }

                if (!$hasAnyField) {
                    $validator->errors()->add(
                        'payload',
                        'Minimal satu field pengaturan atau file gambar harus dikirim untuk diperbarui.'
                    );
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status'  => 'error',
            'message' => 'Validasi gagal. Periksa kembali data pengaturan profil.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}

