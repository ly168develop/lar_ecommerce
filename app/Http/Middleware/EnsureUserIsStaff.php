<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only users holding the `admin.access` permission may enter the admin area. */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->can('admin.access'), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
