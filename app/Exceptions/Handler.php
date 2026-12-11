<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Redirect unauthenticated users to the login screen.
     *
     * Rendered here rather than by a middleware, so the Location header can be
     * made path-only in the Base44 preview: the preview proxy rewrites the Host
     * header, and an absolute URL would send the browser to a different origin
     * than the panel it is embedded in. Preview only; unchanged elsewhere.
     */
    protected function unauthenticated($request, \Illuminate\Auth\AuthenticationException $exception)
    {
        $response = parent::unauthenticated($request, $exception);

        if (env('BASE44_PREVIEW_MODE') === '1' && $response->headers->has('Location')) {
            $location = (string) $response->headers->get('Location');
            $path = parse_url($location, PHP_URL_PATH) ?: '/login';
            $query = parse_url($location, PHP_URL_QUERY);
            $response->headers->set('Location', $path.($query !== null ? '?'.$query : ''));
        }

        return $response;
    }
}
