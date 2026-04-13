<?php

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use App\Enums\ProjectStatus;
use Filament\Forms\Components\Select;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                TextInput::make('original_archive_name')
                    ->required(),
                TextInput::make('storage_path')
                    ->required(),
                TextInput::make('processed_storage_path'),
                Select::make('status')
                    ->label('status')
                    ->required()
                    ->options(ProjectStatus::class)
                    ->default(ProjectStatus::Pending),
            ]);
    }
}
