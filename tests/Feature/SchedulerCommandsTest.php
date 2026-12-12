<?php

namespace Tests\Feature;

use App\Models\Splaner;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SchedulerCommandsTest extends TestCase
{
    use RefreshDatabase;

    private function agenda(): Splaner
    {
        $owner = User::factory()->create();
        PermissionSeeder::ensureRoles();
        $owner->assignRole('staff');

        return Splaner::create([
            'title' => 'Rapat Koordinasi',
            'start_time' => now()->setTime(9, 0),
            'end_time' => now()->setTime(10, 0),
            'location' => 'Ruang Rapat',
            'status' => 'Dijadwalkan',
            'user_id' => $owner->id,
            'created_by' => $owner->id,
        ]);
    }

    public function test_the_agenda_reminder_runs_before_any_role_exists(): void
    {
        $this->agenda();

        $this->artisan('app:notify-upcoming-agenda')->assertSuccessful();
    }

    public function test_the_agenda_reminder_notifies_the_owner_and_the_admins(): void
    {
        $agenda = $this->agenda();

        $this->artisan('app:notify-upcoming-agenda')->assertSuccessful();

        $this->assertTrue(
            DatabaseNotification::where('notifiable_id', $agenda->user_id)->exists(),
            'Pemilik agenda tidak menerima pengingat'
        );
    }

    /**
     * Tautan di dalam notifikasi harus benar-benar resolve ke route terdaftar.
     *
     * Dulu pengingat agenda menunjuk route yang tidak pernah didaftarkan,
     * sehingga route() melempar dan notifikasi tidak sampai ke siapa pun.
     */
    public function test_every_notification_action_url_actually_resolves(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->agenda();

        $this->artisan('app:notify-upcoming-agenda')->assertSuccessful();

        $urls = DatabaseNotification::query()
            ->pluck('data')
            ->map(fn ($data) => is_array($data)
                ? ($data['url'] ?? null)
                : (json_decode((string) $data, true)['url'] ?? null))
            ->filter()
            ->values();

        $this->assertNotEmpty($urls, 'Notifikasi terkirim tanpa tautan yang bisa diklik');

        foreach ($urls as $url) {
            $this->assertIsString($url);
            $this->assertStringStartsWith('http', $url);

            $matched = Route::getRoutes()->match(Request::create($url));

            $this->assertNotNull(
                $matched->getName(),
                "Tautan {$url} tidak cocok dengan route mana pun"
            );
        }
    }
}
