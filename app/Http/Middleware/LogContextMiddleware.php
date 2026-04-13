<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Context;

class LogContextMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $traceId = $request->header('X-Trace-Id', Str::uuid()->toString());

        Context::add([
            'trace_id' => $traceId,
        ]);

        # определим, попадет успешный лог в выборку или нет
        $sampleRate = config('logging.sample_rate', 1);
        if ($sampleRate > 0 && rand(1, 100) <= $sampleRate) {
            Context::add('log_force_flush', true);
        }

        $response = $next($request);
        $response->headers->set('X-Trace-Id', $traceId);

        return $response;
    }
}
