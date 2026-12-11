<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        // The preview proxy rewrites the Host header, so an absolute URL here
        // would send the browser to a different origin than the preview panel
        // (breaking the embed). A path-only URL keeps the current host.
        if (env('BASE44_PREVIEW_MODE') === '1') {
            return '/login';
        }

        return route('login');
    }
}
