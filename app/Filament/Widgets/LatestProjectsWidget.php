<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class LatestProjectsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;
    
    protected int | string | array $columnSpan = [
        'md' => 2,
        'xl' => 2,
    ];

    protected ?string $pollingInterval = '10s';

    protected function getTableHeading(): string
    {
        return 'Latest Projects';
    }

    public function table(Table $table): Table
    {
        $period = $this->filters['period'] ?? 'all';

        return $table
            ->query(
                Project::query()
                    ->inPeriod($period)
                    ->latest()
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('original_archive_name')
                    ->label('Archive')
                    ->limit(30)
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
