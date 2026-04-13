<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ProjectsStatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = '5s';


    protected function getStats(): array
    {
        $period = $this->filters['period'] ?? 'all';
        
        $query = Project::query()->inPeriod($period);

        $total = (clone $query)->count();
        $completed = (clone $query)->where('status', ProjectStatus::Completed)->count();
        $failed = (clone $query)->where('status', ProjectStatus::Failed)->count();

        return [
            Stat::make('Total uploads', $total)
                ->description('Total number of uploaded scripts')
                ->descriptionIcon('heroicon-m-inbox-arrow-down')
                ->color('primary'),

            Stat::make('Completed', $completed)
                ->description('Scripts are formatted')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->chart([1, 4, 2, 8, 4, 12, 15]),

            Stat::make('Failed', $failed)
                ->description('Count of failed archives')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
