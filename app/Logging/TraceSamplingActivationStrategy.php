<?php

namespace App\Logging;

use Monolog\Handler\FingersCrossed\ActivationStrategyInterface;
use Monolog\LogRecord;
use Monolog\Level;
use Illuminate\Support\Facades\Context;

class TraceSamplingActivationStrategy implements ActivationStrategyInterface
{
    private Level $errorLevel;

    public function __construct(Level $errorLevel = Level::Error)
    {
        $this->errorLevel = $errorLevel;
    }

    public function isHandlerActivated(array|LogRecord $record): bool
    {
        $level = $record instanceof LogRecord ? $record->level : Level::fromName($record['level_name']);
        
        # В любом случае активируем, если это реальная ошибка
        if ($level->value >= $this->errorLevel->value) {
            return true;
        }

        #Если при старте запроса или джоба мы кинули кубик и он выпал удачно,
        #этот флаг будет в Context. И логгер запишет весь трейс
        return (bool) Context::get('log_force_flush', false);
    }
}
