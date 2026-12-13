<?php

namespace App\Http\Middleware;

use App\Services\Admin\AdminAutomationService;
use App\Services\Admin\UserSessionLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackUserSessionActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            app(UserSessionLogService::class)->touchActiveSession(auth()->user(), $request);
        }

        app(AdminAutomationService::class)->tickIfNeeded();

        return $next($request);
    }
}
