<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\ANRISeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class DisposisiObserverTest extends TestCase
{
    use RefreshDatabase;

    protected User $sender;

    protected User $recipient;

    protected SuratMasuk $surat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(ANRISeeder::class);

        $this->sender = User::where('username', 'admin')->first();
        $this->recipient = User::where('username', 'kabag1')->first();

        $this->surat = SuratMasuk::factory()->create([
            'tujuan_user_id' => $this->sender->id,
        ]);
    }

    protected function countNotificationsFor(Model $user): int
    {
        return DatabaseNotification::where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->count();
    }

    /** @test */
    public function test_it_sends_notification_to_recipient_when_disposisi_created()
    {
        $before = $this->countNotificationsFor($this->recipient);

        $disposisi = Disposisi::create([
            'surat_masuk_id' => $this->surat->id,
            'dari_user_id' => $this->sender->id,
            'kepada_user_id' => $this->recipient->id,
            'instruksi' => 'Tindaklanjuti segera',
            'prioritas' => 'Tinggi',
            'status' => 'Pending',
        ]);

        // Force reload relationships
        $disposisi->refresh();

        $after = $this->countNotificationsFor($this->recipient);
        $this->assertGreaterThan($before, $after);
    }

    /** @test */
    public function test_it_sends_notification_to_sender_when_status_updated()
    {
        $disposisi = Disposisi::create([
            'surat_masuk_id' => $this->surat->id,
            'dari_user_id' => $this->sender->id,
            'kepada_user_id' => $this->recipient->id,
            'instruksi' => 'Tindaklanjuti',
            'prioritas' => 'Sedang',
            'status' => 'Pending',
        ]);

        $before = $this->countNotificationsFor($this->sender);

        $disposisi->update([
            'status' => 'Selesai',
        ]);

        $after = $this->countNotificationsFor($this->sender);
        $this->assertGreaterThan($before, $after);
    }

    /** @test */
    public function test_it_handles_disposisi_for_surat_keluar()
    {
        $suratKeluar = SuratKeluar::factory()->create([
            'penandatangan_id' => $this->sender->id,
        ]);

        $before = $this->countNotificationsFor($this->recipient);

        $disposisi = Disposisi::create([
            'surat_keluar_id' => $suratKeluar->id,
            'dari_user_id' => $this->sender->id,
            'kepada_user_id' => $this->recipient->id,
            'instruksi' => 'Review surat keluar',
            'prioritas' => 'Tinggi',
            'status' => 'Pending',
        ]);

        $after = $this->countNotificationsFor($this->recipient);
        $this->assertGreaterThan($before, $after);
    }

    /** @test */
    public function test_it_does_not_send_notification_for_non_status_changes()
    {
        $disposisi = Disposisi::create([
            'surat_masuk_id' => $this->surat->id,
            'dari_user_id' => $this->sender->id,
            'kepada_user_id' => $this->recipient->id,
            'instruksi' => 'Original instruction',
            'prioritas' => 'Rendah',
            'status' => 'Pending',
        ]);

        $before = $this->countNotificationsFor($this->sender);

        // Update non-status field
        $disposisi->update([
            'instruksi' => 'Updated instruction',
        ]);

        $after = $this->countNotificationsFor($this->sender);
        $this->assertEquals($before, $after);
    }
}
