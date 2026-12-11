<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan X-Robots-Tag: noindex, nofollow untuk:
 *  - seluruh situs bila APP_ENV bukan production (local/staging),
 *  - halaman auth, aplikasi trip, dan panel admin (config seo.noindex_routes),
 *  - semua respon error (status >= 400).
 *
 * Halaman memakai @section('robots') untuk meta tag yang sama di <head>.
 */
class SetRobotsTag
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldNoindex($request, $response)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    private function shouldNoindex(Request $request, Response $response): bool
    {
        if (! app()->isProduction() || $response->getStatusCode() >= 400) {
            return true;
        }

        $route = $request->route();

        if ($route === null || ! method_exists($route, 'named')) {
            return false;
        }

        return $route->named((array) config('seo.noindex_routes', []));
    }
}
