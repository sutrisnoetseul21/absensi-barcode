<?php

namespace Tests\Feature\Api\Mobile;

use App\Jobs\SendLeaveRequestWaNotificationJob;
use App\Models\EnrollmentSiswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasAjaran;
use App\Models\LeaveRequest;
use App\Models\Siswa;
use App\Models\SpikapLaporan;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Services\SpikapNotificationService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SpikapUpdateStatusCompatTest extends TestCase
{
    use RefreshDatabase;

    private function seedSpikapScenario(): array
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']);

        $user = User::factory()->create([
            'is_super_admin' => true,
            'email'          => 'admin.spikap@sekolah.test',
        ]);
        $user->assignRole('super_admin');

        $guru = Guru::create([
            'user_id' => $user->id,
            'name'    => 'Guru Penguji SPIKAP',
            'nip'     => '198001012010011055',
            'no_hp'   => '081234567890',
        ]);

        $siswa = Siswa::create([
            'name'   => 'Siswa Pelapor',
            'nisn'   => '0055555555',
            'nis'    => '555',
            'gender' => 'L',
            'status' => 'aktif',
        ]);

        $laporan = SpikapLaporan::create([
            'student_id'        => $siswa->id,
            'sifat_laporan'     => 'biasa',
            'jenis_perundungan' => 'verbal',
            'uraian_kejadian'   => 'Kronologi uji coba',
            'lokasi_kejadian'   => 'Kelas 7A',
            'tujuan_penerima'   => 'wali_kelas',
            'status'            => 'diterima',
        ]);

        return [$user, $guru, $laporan];
    }

    public function test_spikap_update_status_accepts_android_and_original_payload_keys(): void
    {
        [$user, , $laporan] = $this->seedSpikapScenario();

        $waCalls = 0;
        $this->mock(SpikapNotificationService::class, function ($mock) use (&$waCalls): void {
            $mock->shouldReceive('sendStatusUpdateNotificationToSiswaDanOrtu')
                ->andReturnUsing(function () use (&$waCalls): array {
                    $waCalls++;
                    return ['status' => 'sent'];
                });
        });

        Sanctum::actingAs($user);

        // 1. Payload Android: status_baru + notify_wa=false -> 200 & WA TIDAK dikirim
        $this->postJson("/api/v1/guru/spikap/laporan/{$laporan->id}/status", [
            'status_baru' => 'dalam_investigasi',
            'catatan'     => 'Sedang diperiksa dari Android',
            'notify_wa'   => false,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'dalam_investigasi')
            ->assertJsonPath('data.wa_notif_sent', false);

        $this->assertSame(0, $waCalls);
        $this->assertSame('dalam_investigasi', $laporan->fresh()->status);

        // 2. Payload Android: status_baru + notify_wa=true -> 200 & WA dikirim
        $this->postJson("/api/v1/guru/spikap/laporan/{$laporan->id}/status", [
            'status_baru' => 'selesai',
            'catatan'     => 'Kasus selesai dari Android',
            'notify_wa'   => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.wa_notif_sent', true);

        $this->assertSame(1, $waCalls);

        // 3. Payload asli: status + notify_whatsapp=false -> tetap kompatibel
        $this->postJson("/api/v1/guru/spikap/laporan/{$laporan->id}/status", [
            'status'          => 'diterima',
            'catatan'         => 'Dibuka kembali via key asli',
            'notify_whatsapp' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'diterima')
            ->assertJsonPath('data.wa_notif_sent', false);

        $this->assertSame(1, $waCalls);
    }

    public function test_leave_request_wa_job_logs_error_and_falls_back_to_text_when_media_fails(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('leave_attachments/surat.jpg', 'fake-image-bytes');

        config()->set('services.whatsapp.base_url', 'https://wa.example.test');
        config()->set('services.whatsapp.api_key', 'super-secret-wa-key');

        WhatsAppSetting::current()->update([
            'is_active'                      => true,
            'base_url'                       => 'https://wa.example.test',
            'instance_name'                  => 'sekolah',
            'api_key'                        => 'super-secret-wa-key',
            'send_window_start'              => '00:00:00',
            'send_window_end'                => '23:59:59',
            'delay_between_messages_seconds' => 0,
        ]);

        $ta = TahunAjaran::create(['name' => '2026/2027', 'start_year' => 2026, 'end_year' => 2027, 'status' => 'aktif']);
        $kelas = Kelas::create(['name' => '7A', 'grade_level' => 7]);
        $guru = Guru::create(['name' => 'Wali Kelas 7A', 'no_hp' => '081234567890']);
        KelasAjaran::create(['class_id' => $kelas->id, 'academic_year_id' => $ta->id, 'teacher_id' => $guru->id]);

        $siswa = Siswa::create(['name' => 'Siswa Izin', 'nisn' => '0066666666', 'nis' => '666', 'gender' => 'L', 'status' => 'aktif']);
        EnrollmentSiswa::create(['student_id' => $siswa->id, 'class_id' => $kelas->id, 'academic_year_id' => $ta->id, 'status' => 'aktif']);

        $leave = LeaveRequest::create([
            'student_id'       => $siswa->id,
            'academic_year_id' => $ta->id,
            'type'             => 'sakit',
            'duration_days'    => 1,
            'start_date'       => now()->toDateString(),
            'end_date'         => now()->toDateString(),
            'reason'           => 'Demam tinggi',
            'status'           => 'pending',
            'file_paths'       => ['leave_attachments/surat.jpg'],
        ]);
        $leave->forceFill(['approval_token' => 'test-approval-token-123'])->save();

        // sendMedia gagal 400 (baik base64 maupun signed URL), tapi sendText berhasil 200
        Http::fake([
            'https://wa.example.test/message/sendMedia/*' => Http::response(['error' => 'Media payload rejected'], 400),
            'https://wa.example.test/message/sendText/*'  => Http::response(['status' => 'sent'], 200),
        ]);

        $waService = new WhatsAppGatewayService();
        (new SendLeaveRequestWaNotificationJob($leave->id))->handle($waService);

        $this->assertNotNull($leave->fresh()->wa_text_sent_at);
        $this->assertStringContainsString('HTTP 400', (string) $waService->getLastError());
        $this->assertStringNotContainsString('super-secret-wa-key', (string) $waService->getLastError());

        Http::assertSentCount(3); // 1x base64 + 1x signed URL + 1x fallback text
    }
}
