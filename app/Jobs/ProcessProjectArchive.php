<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\ArchiveFormatterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use App\Enums\ProjectStatus;

class ProcessProjectArchive implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $project;

    
    # Количество попыток перезапуска задачи при ошибке.

    public $tries = 3;

    
    # Удалить задачу из очереди, если время ожидания истекло.
    public $failOnTimeout = true;

    # Максимальное время выполнения (сек).
    public $timeout = 600;

    public function __construct(Project $project)
    {
        $this->project = $project;
    }

    # Указываем время задержки между повторами (60с, 5 мин, 10 мин).
    public function backoff(): array
    {
        return [60, 300, 600];
    }

    public function handle(ArchiveFormatterService $formatterService): void
    {
        Log::info("process_project_job_started", ['project_id' => $this->project->id, 'attempt' => $this->attempts()]);

        # Помечаем как "в обработке" только если это первая попытка или если статус был сброшен
        if ($this->project->status !== ProjectStatus::Processing) {
            $this->project->update(['status' => ProjectStatus::Processing]);
        }

        $processedPath = $formatterService->process($this->project);

        $this->project->update([
            'processed_storage_path' => $processedPath,
            'status' => ProjectStatus::Completed
        ]);
        
        Log::info("process_project_job_completed", ['project_id' => $this->project->id]);
    }

    # Вызывается, когда все попытки ($tries) исчерпаны.
    public function failed(\Throwable $exception): void
    {
        Log::error("process_project_job_permanently_failed: " . $this->project->id, [
            'message' => $exception->getMessage(),
            'exception' => $exception
        ]);

        $this->project->update(['status' => ProjectStatus::Failed]);
    }
}
