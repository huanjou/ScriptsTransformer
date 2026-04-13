<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProjectService
{
    public function createProjectFromArchive(UploadedFile $file, User $user): Project
    {
        $originalName = $file->getClientOriginalName();

        $path = $file->storeAs(
            "projects/user_{$user->id}",
            $originalName
        );

        $project = Project::create([
            'user_id' => $user->id,
            'original_archive_name' => $originalName,
            'storage_path' => $path,
            'status' => 'pending'
        ]);

        Log::debug('project_created', ['project_id' => $project->id, 'path' => $path]);

        return $project;
    }

    public function processUploads(array $files, User $user): array
    {
        $batchId = Str::uuid()->toString();
        Context::add('batch_id', $batchId);

        Log::info('process_project_job_starting', ['batch_id' => $batchId, 'count' => count($files)]);

        $projects = [];
        foreach ($files as $file) {
            $project = $this->createProjectFromArchive($file, $user);
            \App\Jobs\ProcessProjectArchive::dispatch($project);
            $projects[] = $project;
        }

        Context::forget('batch_id');

        return $projects;
    }

    public function getUserProjects(User $user)
    {
        return Project::where('user_id', $user->id)->latest()->get();
    }

    public function downloadProject(Project $project, User $user)
    {
        if ($project->user_id !== $user->id) {
            Log::warning('access_denied', ['project_id' => $project->id, 'user_id' => $user->id]);
            abort(403);
        }

        $path = $project->processed_storage_path ?? $project->storage_path;
        Log::info('download_starting', ['project_id' => $project->id, 'path' => $path]);
        
        return \Illuminate\Support\Facades\Storage::download($path, "formatted_" . $project->original_archive_name);
    }
}
