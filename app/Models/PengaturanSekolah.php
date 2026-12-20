<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanSekolah extends Model
{
    use HasUuids;

    protected $table = 'school_settings';

    protected $fillable = [
        'school_name',
        'school_level',
        'school_status',
        'nama_perpustakaan',
        'school_address',
        'school_email',
        'school_phone',
        'school_logo_path',
        'district_logo_path',
        'hero_image_path',
        'login_background_path',
        'principal_name',
        'principal_nip',
        'kota',
        'tempat_rapor',
        'tanggal_rapor',
        'principal_signature_path',
        'checkin_time',
        'batas_scan_datang_time',
        'start_scan_out_time',
        'enable_checkout',
        'auto_alpa_active',
        'auto_alpa_time',
        'last_auto_alpa_run_date',
        'work_days_type',
        'work_days_history',
        'late_threshold_minutes',
        'academic_year_id_active',
        'enable_promotion_features',
        'barcode_scan_mode',
        'lama_pinjam_buku_hari',
        'last_barcode_number',
        'theme_primary',
        'theme_secondary',
        'theme_accent',
        'theme_warning',
        'theme_danger',
        'theme_info',
        'web_template',
        'enable_sholat_dhuhur',
        'enable_sholat_jumat',
        'enable_sholat_dhuha',
        'sholat_dhuha_days',
        'sholat_dhuha_sync_time',
        'enable_presensi_kbm',
        'enable_ekstrakurikuler',
        // Portal Management
        'maintenance_portal_siswa',
        'maintenance_portal_guru',
        'maintenance_portal_perpustakaan',
        'welcome_message_siswa',
        'welcome_message_guru',
        'welcome_message_perpustakaan',
        'global_announcement_active',
        'global_announcement',
        'is_barcode_setup_completed',
        // Pengaturan Semester & CBT
        'active_semester',
        'cbt_driver',
        'cbt_api_url',
        'cbt_api_key',
    ];

    protected $casts = [
        'checkin_time'                    => 'string',
        'enable_checkout'                 => 'boolean',
        'enable_sholat_dhuhur'            => 'boolean',
        'enable_sholat_jumat'             => 'boolean',
        'enable_sholat_dhuha'             => 'boolean',
        'sholat_dhuha_days'               => 'array',
        'sholat_dhuha_sync_time'          => 'string',
        'enable_presensi_kbm'             => 'boolean',
        'enable_ekstrakurikuler'          => 'boolean',
        'auto_alpa_active'                => 'boolean',
        'auto_alpa_time'                  => 'string',
        'last_auto_alpa_run_date'         => 'date',
        'late_threshold_minutes'          => 'integer',
        'enable_promotion_features'       => 'boolean',
        'work_days_history'               => 'array',
        'lama_pinjam_buku_hari'           => 'integer',
        'maintenance_portal_siswa'        => 'boolean',
        'maintenance_portal_guru'         => 'boolean',
        'maintenance_portal_perpustakaan' => 'boolean',
        'global_announcement_active'      => 'boolean',
        'is_barcode_setup_completed'      => 'boolean',
        'tanggal_rapor'                   => 'date',
        'cbt_api_key'                     => 'encrypted',
    ];

    // Tahun ajaran yang sedang aktif
    public function tahunAjaranAktif(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'academic_year_id_active');
    }

    /**
     * Accessor alias nama_sekolah -> school_name agar kompatibel di seluruh controller/view
     */
    public function getNamaSekolahAttribute(): ?string
    {
        return $this->school_name;
    }

    /**
     * Accessor alias logo_path -> school_logo_path agar kompatibel di seluruh controller/view
     */
    public function getLogoPathAttribute(): ?string
    {
        return $this->school_logo_path;
    }

    /**
     * Daftar opsi hari pelaksanaan Sholat Dhuha (ISO weekday 1=Senin .. 6=Sabtu).
     *
     * @return array<int, string>
     */
    public static function sholatDhuhaDayOptions(): array
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
    }

    /**
     * Daftar hari pelaksanaan Sholat Dhuha yang tersimpan (dinormalisasi ke integer unik terurut).
     *
     * @return list<int>
     */
    public function getSholatDhuhaDaysNormalized(): array
    {
        $raw = $this->sholat_dhuha_days;
        if (! is_array($raw)) {
            return [];
        }

        $days = [];
        foreach ($raw as $val) {
            $day = (int) $val;
            if ($day >= 1 && $day <= 6) {
                $days[$day] = $day;
            }
        }

        ksort($days);

        return array_values($days);
    }

    /**
     * Label nama hari pelaksanaan Sholat Dhuha yang aktif (misal: ['Senin', 'Kamis']).
     *
     * @return list<string>
     */
    public function getSholatDhuhaDayLabels(): array
    {
        $options = self::sholatDhuhaDayOptions();

        return array_values(array_map(
            static fn (int $day): string => $options[$day],
            $this->getSholatDhuhaDaysNormalized()
        ));
    }

    /**
     * Ambil pengaturan sekolah (tabel hanya berisi 1 baris).
     */
    public static function current(): ?static
    {
        return static::first();
    }
}
