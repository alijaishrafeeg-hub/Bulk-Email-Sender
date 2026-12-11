<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Preview-only shim: keep the browser on the host it actually used.
 *
 * The Base44 preview proxy terminates TLS and rewrites the Host header to an
 * internal host, so Laravel builds absolute URLs pointing at that internal
 * host while the browser sits on the preview panel's origin. Following such a
 * redirect leaves the panel's origin (and its injected bridge), which leaves
 * the panel stuck on "Opening the preview...".
 *
 * When BASE44_PREVIEW_MODE=1 this rewrites absolute URLs for the request host
 * to path-only URLs, in the Location header and in HTML responses. Anything
 * pointing at another host is left untouched. Unset/any other value: no-op.
 */
class PreviewRelativeUrls
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (env('BASE44_PREVIEW_MODE') !== '1') {
            return $response;
        }

        $host = $request->getHost();
        if ($host === '') {
            return $response;
        }

        $absolute = ['https://'.$host, 'http://'.$host];

        $location = $response->headers->get('Location');
        if ($location !== null) {
            $locationHost = parse_url($location, PHP_URL_HOST);
            if ($locationHost !== null && strcasecmp($locationHost, $host) === 0) {
                $path = parse_url($location, PHP_URL_PATH);
                if (! is_string($path) || $path === '') {
                    $path = '/';
                }
                $query = parse_url($location, PHP_URL_QUERY);
                $response->headers->set('Location', $path.($query !== null ? '?'.$query : ''));
            }
        }

        $contentType = (string) $response->headers->get('Content-Type');
        if (str_contains($contentType, 'text/html') && method_exists($response, 'getContent')) {
            $html = $response->getContent();
            if (is_string($html) && $html !== '') {
                foreach ($absolute as $base) {
                    // Keep the site root as "/" — replacing it with '' would
                    // leave href="" (current page) for every link to home.
                    $html = str_replace(['"'.$base.'"', "'".$base."'"], ['"/"', "'/'"], $html);
                    $html = str_replace($base.'/', '/', $html);
                }
                $response->setContent(str_replace($absolute, '', $html));
            }
        }

        return $response;
    }
}
