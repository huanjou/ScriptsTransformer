<?php

use App\Models\User;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;

test('guest is redirected to login from formatter page', function () {
    $response = $this->get('/formatter');

    $response->assertRedirect('/login');
});

test('authenticated user can access formatter page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/formatter');

    $response->assertStatus(200);
});

test('user cannot download another users project', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    
    $project = Project::create([
        'user_id' => $owner->id,
        'original_archive_name' => 'test.zip',
        'storage_path' => 'projects/test.zip',
        'status' => 'pending'
    ]);

    $response = $this->actingAs($otherUser)->get("/projects/{$project->id}/download");

    $response->assertStatus(403);
});
