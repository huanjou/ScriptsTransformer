<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use App\Enums\ProjectStatus;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class ProjectStatusRatioChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 1;

    protected ?string $heading = 'Success vs Fail Ratio';
    protected ?string $maxHeight = '300px';
    protected ?string $pollingInterval = '10s';

    protected function getData(): array
    {
        $period = $this->filters['period'] ?? 'all';
        $query = Project::query()->inPeriod($period);

        $completed = (clone $query)->where('status', ProjectStatus::Completed)->count();
        $failed = (clone $query)->where('status', ProjectStatus::Failed)->count();
        $pending = (clone $query)->where('status', ProjectStatus::Pending)->count();

        return [
            'datasets' => [
                [
                    'label' => 'Projects',
                    'data' => [$completed, $failed, $pending],
                    'backgroundColor' => [
                        'rgb(16, 185, 129)',
                        'rgb(239, 68, 68)',
                        'rgb(245, 158, 11)',
                    ],
                ],
            ],
            'labels' => ['Completed', 'Failed', 'Pending'],
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
