<?php

namespace App\Http\Middleware;

use App\Support\ContentComparison;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Switches the content comparison mode on (`?compare=1`) or off (`?compare=0`), see {@see ContentComparison}.
 */
class ToggleContentComparison
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        ContentComparison::toggle($request);

        return $next($request);
    }
}
