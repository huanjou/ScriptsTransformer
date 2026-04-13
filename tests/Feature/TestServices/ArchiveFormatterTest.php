<?php

use App\Models\Project;
use App\Services\ArchiveFormatterService;
use Illuminate\Support\Facades\Storage;

it('formats archive correctly on happy path', function () {
    // 1. Arrange: используем твой новый "грязный" архив!
    $originalPath = $this->generateDirtyTestArchive('dirty_test.zip');
    $project = new \App\Models\Project(['storage_path' => $originalPath]);
    
    $service = app(\App\Services\ArchiveFormatterService::class);

    // 2. Act
    $processedPath = $service->process($project);

    // 3. Assert
    $processedHtml = $this->extractAndGetHtml($processedPath);

    expect($processedHtml)
        // Проверяем, что пути без кавычек и с диким форматированием были распознаны и нормализованы!
        ->toContain('src="Files/logo.jpg"')
        ->toContain('url(\'Files/hero.jpg\')') // Сущности &quot; в CSS должны быть обработаны
        
        // Проверяем, что Base64 картинка выжила и не сломалась
        ->toContain('data:image/gif;base64')
        ->not->toContain('Files/data:image')

        // Проверяем, что закодированная ссылка (&#104;...) была распознана как внешняя и заменена!
        ->toContain('href="{{link}}"')
        ->not->toContain('offer.com/buy')
        
        // Проверяем, что безопасные вещи не тронуты
        ->toContain('href="#form"')
        ->toContain('href="mailto:spam@test.com"')
        ->toContain('href=""')

        // И, конечно, базовая зачистка отработала
        ->not->toContain('<iframe')
        ->not->toContain('<object')
        ->not->toContain('<base')
        ->not->toContain('analytics.com')
        ->not->toContain('cdnjs.cloudflare.com');
});