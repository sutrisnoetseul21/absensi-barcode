<?php

namespace Tests\Feature\PortalGuru;

use App\Livewire\GuruMainDashboard;
use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuruMainDashboardSholatDhuhaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sholat_dhuha_button_and_card_only_appear_on_scheduled_day(): void
    {
        // Kunci hari uji ke Rabu (ISO 3) agar tidak jatuh di Sabtu/Minggu
        Carbon::setTestNow(Carbon::create(2026, 12, 30, 8, 0, 0, 'Asia/Jakarta'));

        try {
            $ta = TahunAjaran::create([
                'name'       => '2026/2027',
                'start_year' => 2026,
                'end_year'   => 2027,
                'status'     => 'aktif',
            ]);

            $settings = PengaturanSekolah::create([
                'school_name'             => 'SMP Uji Dhuha',
                'academic_year_id_active' => $ta->id,
                'work_days_type'          => '5_hari',
                'enable_sholat_dhuhur'    => true,
                'enable_sholat_dhuha'     => true,
                'sholat_dhuha_days'       => [2], // Selasa saja -> Rabu tidak terjadwal
            ]);

            $user = User::factory()->create(['email' => 'guru.dhuha@sekolah.test']);
            Guru::create([
                'user_id' => $user->id,
                'name'    => 'Guru Uji',
                'nip'     => '198001012010011009',
            ]);

            $this->actingAs($user);

            // Hari ini Rabu (3), jadwal hanya Selasa (2) -> tombol & kartu Dhuha TIDAK tampil
            Livewire::test(GuruMainDashboard::class)
                ->assertSet('isHariSholatDhuha', false)
                ->assertDontSee('Scan Dhuha')
                ->assertSee('Scan Dhuhur');

            // Ubah jadwal menyertakan Rabu (3) -> tombol & kartu Dhuha TAMPIL
            $settings->update(['sholat_dhuha_days' => [3]]);

            Livewire::test(GuruMainDashboard::class)
                ->assertSet('isHariSholatDhuha', true)
                ->assertSee('Sholat Dhuha')
                ->assertSee('Scan Dhuha');
        } finally {
            Carbon::setTestNow();
        }
    }
}
