<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProjectsActivityChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Project Activity';
    protected ?string $maxHeight = '300px';
    protected ?string $pollingInterval = '10s';

    protected function getData(): array
    {
        $period = $this->filters['period'] ?? 'all';
        $query = Project::query()->inPeriod($period);

        $isLargePeriod = in_array($period, ['year', 'all']);
        
        $data = $query
            ->select(
                DB::raw($isLargePeriod ? "TO_CHAR(created_at, 'YYYY-MM') as date" : "created_at::date as date"),
                DB::raw('count(*) as count')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Uploads',
                    'data' => array_values($data),
                    'fill' => 'start',
                    'tension' => 0.4,
                    'borderColor' => 'rgb(79, 70, 229)',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.1)',
                ],
            ],
            'labels' => array_keys($data),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
