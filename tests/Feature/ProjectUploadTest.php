<?php

use App\Models\User;
use App\Models\Project;
use App\Jobs\ProcessProjectArchive;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can upload archives and trigger background processing', function () {
    Storage::fake('local');
    Queue::fake();

    $user = User::factory()->create();
    
    // Имитируем загрузку двух файлов
    $file1 = UploadedFile::fake()->create('archive1.zip', 100);
    $file2 = UploadedFile::fake()->create('archive2.zip', 200);

    $response = $this->actingAs($user)->postJson('/api/upload', [
        'files' => [$file1, $file2]
    ]);

    $response->assertStatus(200)
             ->assertJsonPath('success', true);

    // 1. Проверяем, что файлы сохранены физически
    Storage::disk('local')->assertExists("projects/user_{$user->id}/archive1.zip");
    Storage::disk('local')->assertExists("projects/user_{$user->id}/archive2.zip");

    // 2. Проверяем записи в базе данных
    $this->assertDatabaseHas('projects', [
        'user_id' => $user->id,
        'original_archive_name' => 'archive1.zip',
        'status' => 'pending'
    ]);
    
    $this->assertDatabaseCount('projects', 2);

    // 3. Проверяем, что задачи были отправлены в очередь
    Queue::assertPushed(ProcessProjectArchive::class, 2);
});

test('upload validation fails if no files provided', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/upload', [
        'files' => []
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['files']);
});
