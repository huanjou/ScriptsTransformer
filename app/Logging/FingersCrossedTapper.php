<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\Handler\FingersCrossedHandler;
use Monolog\Level;

class FingersCrossedTapper
{
    public function __invoke(Logger $logger)
    {
        $handlers = $logger->getHandlers();

        if (count($handlers) > 0) {
            $fingersCrossedHandler = new FingersCrossedHandler(
                $handlers[0],
                new TraceSamplingActivationStrategy(Level::Error)
            );

            $logger->setHandlers([$fingersCrossedHandler]);
        }
    }
}
