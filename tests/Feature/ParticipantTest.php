<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParticipantTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_list_search_and_view_participant_detail(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        $participant = Participant::create([
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@example.test',
            'phone' => '08123456789',
        ]);

        $course = Course::create([
            'code' => 'WEB-10',
            'name' => 'Web Modern',
            'fee' => 200000,
            'quota' => 20,
            'start_date' => '2026-12-10',
            'status' => 'open',
        ]);

        Enrollment::create([
            'participant_id' => $participant->id,
            'course_id' => $course->id,
            'status' => 'registered',
        ]);

        $this->actingAs($operator);

        $this->get('/participants?q=Nadia')
            ->assertStatus(200)
            ->assertSee('Nadia Kusuma')
            ->assertSee('1 kursus');

        $this->get('/participants/' . $participant->id)
            ->assertStatus(200)
            ->assertSee('Nadia Kusuma')
            ->assertSee('Web Modern');
    }

    public function test_staff_can_create_and_edit_participant_with_private_photo(): void
    {
        Storage::fake('local');
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->actingAs($operator);

        $photo = UploadedFile::fake()->image('peserta.jpg', 300, 300);

        $create = $this->post('/participants', [
            'name' => 'Raka Pratama',
            'email' => 'RAKA@EXAMPLE.TEST',
            'phone' => '081299988877',
            'photo' => $photo,
        ]);

        $create->assertRedirect('/participants');
        $participant = Participant::where('email', 'raka@example.test')->firstOrFail();
        $this->assertNotNull($participant->photo);
        Storage::disk('local')->assertExists($participant->photo);

        $this->get('/participants/' . $participant->id . '/photo')
            ->assertStatus(200);

        $newPhoto = UploadedFile::fake()->image('peserta-baru.webp', 300, 300);
        $oldPath = $participant->photo;

        $update = $this->put('/participants/' . $participant->id, [
            'name' => 'Raka Pratama Updated',
            'email' => 'raka@example.test',
            'phone' => '081200001111',
            'photo' => $newPhoto,
        ]);

        $update->assertRedirect('/participants/' . $participant->id);
        $fresh = $participant->fresh();
        $this->assertSame('Raka Pratama Updated', $fresh->name);
        $this->assertNotSame($oldPath, $fresh->photo);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($fresh->photo);
    }

    public function test_participant_validation_rejects_duplicate_email_and_invalid_photo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Participant::create(['name' => 'Existing', 'email' => 'dup@example.test']);

        $this->actingAs($admin);

        $badFile = UploadedFile::fake()->create('malicious.php', 100, 'application/x-php');

        $response = $this->post('/participants', [
            'name' => 'Test',
            'email' => 'dup@example.test',
            'photo' => $badFile,
        ]);

        $response->assertSessionHasErrors(['email', 'photo']);
    }

    public function test_only_admin_can_delete_participant_and_cleanup_photo(): void
    {
        Storage::fake('local');
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $path = UploadedFile::fake()->image('del.png')->store('participants', 'local');
        $participant = Participant::create([
            'name' => 'Target Hapus',
            'email' => 'hapus@example.test',
            'photo' => $path,
        ]);

        $this->actingAs($operator)
            ->delete('/participants/' . $participant->id)
            ->assertStatus(403);
        $this->assertDatabaseHas('participants', ['id' => $participant->id]);

        $this->actingAs($admin)
            ->delete('/participants/' . $participant->id)
            ->assertRedirect('/participants');
        $this->assertDatabaseMissing('participants', ['id' => $participant->id]);
        Storage::disk('local')->assertMissing($path);
    }
}
