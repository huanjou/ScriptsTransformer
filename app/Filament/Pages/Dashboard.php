<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function getColumns(): int | array
    {
        return 3;
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('period')
                    ->label('Time interval')
                    ->options([
                        'today' => 'Today',
                        'week' => 'Last week',
                        'month' => 'Last month',
                        'year' => 'This year',
                        'all' => 'All time',
                    ])
                    ->default('all'),
            ])
            ->columns(3);
    }
}
