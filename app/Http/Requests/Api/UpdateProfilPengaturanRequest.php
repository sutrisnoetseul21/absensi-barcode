<?php

namespace App\Http\Requests\Api;

use App\Support\WebTemplateRegistry;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateProfilPengaturanRequest extends FormRequest
{
    public const FORBIDDEN_SCHOOL_FIELDS = [
        'school_name',
        'nama_sekolah',
        'school_level',
        'school_status',
    ];

    public const ALLOWED_FIELDS = [
        'nama_kepala_sekolah',
        'principal_nip',
        'school_npsn',
        'npsn',
        'school_address',
        'kota',
        'school_email',
        'school_phone',
        'school_logo',
        'district_logo',
        'web_template',
        'theme_primary',
        'theme_secondary',
        'theme_accent',
        'theme_warning',
        'theme_danger',
        'theme_info',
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
            'principal_nip'            => ['sometimes', 'nullable', 'string', 'max:50'],
            'school_npsn'              => ['sometimes', 'nullable', 'string', 'max:30'],
            'npsn'                     => ['sometimes', 'nullable', 'string', 'max:30'],
            'school_address'           => ['sometimes', 'nullable', 'string', 'max:500'],
            'kota'                     => ['sometimes', 'nullable', 'string', 'max:100'],
            'school_email'             => ['sometimes', 'nullable', 'email', 'max:255'],
            'school_phone'             => ['sometimes', 'nullable', 'string', 'max:50'],
            'school_logo'              => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'district_logo'            => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'web_template'             => ['sometimes', 'required', 'string', Rule::in(WebTemplateRegistry::keys())],
            'theme_primary'            => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_secondary'          => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_accent'             => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_warning'            => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_danger'             => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme_info'               => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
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
            'school_email.email'        => 'Format email school_email tidak valid.',
            'school_logo.image'         => 'File school_logo harus berupa gambar yang valid.',
            'school_logo.max'           => 'Ukuran maksimal school_logo adalah 2 MB.',
            'district_logo.image'       => 'File district_logo harus berupa gambar yang valid.',
            'district_logo.max'         => 'Ukuran maksimal district_logo adalah 2 MB.',
            'web_template.in'           => 'Template web tidak valid. Pilihan: ' . implode(', ', WebTemplateRegistry::keys()) . '.',
            'theme_primary.regex'       => 'theme_primary harus berupa kode warna hex valid (contoh: #0284c7).',
            'theme_secondary.regex'     => 'theme_secondary harus berupa kode warna hex valid (contoh: #0369a1).',
            'theme_accent.regex'        => 'theme_accent harus berupa kode warna hex valid (contoh: #10b981).',
            'theme_warning.regex'       => 'theme_warning harus berupa kode warna hex valid (contoh: #f59e0b).',
            'theme_danger.regex'        => 'theme_danger harus berupa kode warna hex valid (contoh: #ef4444).',
            'theme_info.regex'          => 'theme_info harus berupa kode warna hex valid (contoh: #0ea5e9).',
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
                foreach (self::FORBIDDEN_SCHOOL_FIELDS as $forbidden) {
                    if ($this->exists($forbidden)) {
                        $validator->errors()->add(
                            $forbidden,
                            'Pengubahan nama, jenjang, atau status sekolah tidak diizinkan melalui API.'
                        );
                    }
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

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

