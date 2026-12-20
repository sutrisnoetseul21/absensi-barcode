<?php

use App\Models\PresensiNotificationSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        PresensiNotificationSetting::firstOrCreate(
            ['status_presensi' => 'sholat_dhuha'],
            [
                'is_active'      => false,
                'is_auto_send'   => false,
                'auto_send_time' => '09:30:00',
                'recipients'     => ['ortu'],
                'template_pesan' => PresensiNotificationSetting::getDefaultTemplate('sholat_dhuha'),
            ]
        );
    }

    public function down(): void
    {
        PresensiNotificationSetting::where('status_presensi', 'sholat_dhuha')->delete();
    }
};
