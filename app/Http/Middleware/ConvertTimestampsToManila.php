<?php

namespace App\Http\Middleware;

use Closure;

class ConvertTimestampsToManila
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if ($response->original) {
            array_walk_recursive($response->original, function (&$value) {
                if ($value instanceof \Carbon\Carbon) {
                    $value = $value->timezone('Asia/Manila')->toDateTimeString();
                }
            });
        }

        return $response;
    }
}

