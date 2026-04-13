<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadArchiveRequest;
use Illuminate\Support\Facades\Auth;
use App\Services\ProjectService;
use App\Models\Project;
use App\Http\Resources\ProjectResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FormatterController extends Controller
{
    public function fileformatter(Request $request)
    {
        return view('file_formatter');
    }

    public function upload(UploadArchiveRequest $request, ProjectService $projectService)
    {
        $files = $request->file('files');
        
        Log::info('files_upload_request', [
            'files_count' => count($files),
            'user_id' => Auth::id()
        ]);

        $projects = $projectService->processUploads($files, Auth::user());
        
        return response()->json([
            'success' => true,
            'projects' => $projects
        ]);
    }

    public function getProjects(ProjectService $projectService)
    {
        $projects = $projectService->getUserProjects(Auth::user());
        return ProjectResource::collection($projects);
    }

    public function download(Project $project, ProjectService $projectService)
    {
        Log::info('download_request', [
            'project_id' => $project->id,
            'user_id' => Auth::id()
        ]);

        return $projectService->downloadProject($project, Auth::user());
    }
}
