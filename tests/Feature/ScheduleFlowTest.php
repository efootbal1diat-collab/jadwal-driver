<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ScheduleFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_sees_empty_state_when_no_schedule(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Belum ada jadwal');
    }

    public function test_guest_is_redirected_from_admin_to_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
    }

    public function test_admin_can_upload_compressed_image_to_db_and_driver_can_view_and_poll(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@jadwal.test',
            'password' => bcrypt('admin123'),
        ]);

        $today = now()->toDateString();
        $fakeJpg = UploadedFile::fake()->image('jadwal-hari-ini.jpg', 2000, 2600);

        $uploadResponse = $this->actingAs($admin)->post('/admin/schedules', [
            'schedule_date' => $today,
            'image' => $fakeJpg,
            'label' => 'Shift Pagi',
        ]);

        $uploadResponse->assertRedirect('/admin');

        $schedule = Schedule::first();
        $this->assertNotNull($schedule);
        $this->assertNotEmpty($schedule->image_data);
        $this->assertGreaterThan(0, $schedule->image_size);
        $this->assertLessThan(250_000, $schedule->image_size);

        // Admin page renders the uploaded schedule and compressed KB size
        $adminPage = $this->actingAs($admin)->get('/admin');
        $adminPage->assertStatus(200)
            ->assertSee('Shift Pagi')
            ->assertSee('KB');

        // Driver sees the schedule on homepage
        $homeResponse = $this->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Shift Pagi');

        // Real-time JSON feed returns the item without leaking image_data
        $feedResponse = $this->getJson('/feed/schedules?date=' . $today);
        $feedResponse->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('items.0.label', 'Shift Pagi')
            ->assertJsonMissingPath('items.0.image_data');

        // Image route serves the compressed binary from DB
        $imgResponse = $this->get('/media/jadwal/' . $schedule->id);
        $imgResponse->assertStatus(200);
        $this->assertStringStartsWith('image/', (string) $imgResponse->headers->get('Content-Type'));

        // Admin deletes the schedule
        $deleteResponse = $this->actingAs($admin)->delete('/admin/schedules/' . $schedule->id);
        $deleteResponse->assertRedirect('/admin');
        $this->assertDatabaseCount('schedules', 0);
    }

    public function test_admin_can_update_email_and_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@jadwal.test',
            'password' => bcrypt('admin123'),
        ]);

        $response = $this->actingAs($admin)->put('/admin/account', [
            'email' => 'baru@jadwal.test',
            'current_password' => 'admin123',
            'new_password' => 'rahasia99',
            'new_password_confirmation' => 'rahasia99',
        ]);

        $response->assertRedirect('/admin/account');
        $admin->refresh();
        $this->assertSame('baru@jadwal.test', $admin->email);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia99', $admin->password));
    }
}
