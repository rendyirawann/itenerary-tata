<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt dan sitemap.xml dinamis (mengikuti APP_URL & APP_ENV).
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        // Situs hanya boleh dirayapi di production dan bila ada halaman publik.
        if (app()->isProduction() && (array) config('seo.sitemap') !== []) {
            $lines[] = 'Allow: /';

            foreach ((array) config('seo.disallow') as $path) {
                $lines[] = 'Disallow: ' . $path;
            }

            $lines[] = '';
            $lines[] = 'Sitemap: ' . url('sitemap.xml');
        } else {
            // Local/staging, atau aplikasi yang seluruhnya privat.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', now()->addHours(6), function (): string {
            $urls = collect((array) config('seo.sitemap'))
                ->map(fn (array $page): string => sprintf(
                    "  <url>\n    <loc>%s</loc>\n    <lastmod>%s</lastmod>\n    <changefreq>%s</changefreq>\n    <priority>%s</priority>\n  </url>",
                    e(url($page['path'])),
                    $this->lastModified($page['view'] ?? null),
                    $page['changefreq'] ?? 'monthly',
                    $page['priority'] ?? '0.5',
                ))
                ->implode("\n");

            return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
                . $urls . "\n</urlset>\n";
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** Tanggal ubah terakhir dari file view halaman, atau hari ini. */
    private function lastModified(?string $view): string
    {
        $path = $view ? resource_path('views/' . str_replace('.', '/', $view) . '.blade.php') : null;

        return $path && is_file($path)
            ? date('Y-m-d', (int) filemtime($path))
            : now()->toDateString();
    }
}
