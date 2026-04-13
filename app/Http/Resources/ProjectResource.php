<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status,
            'original_archive_name' => $this->original_archive_name,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'), 
            'download_url' => route('project.download', ['project' => $this->id]),
        ];
    }
}
