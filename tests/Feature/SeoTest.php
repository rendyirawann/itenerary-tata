<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Meta SEO halaman masuk, robots.txt, sitemap.xml, dan noindex halaman privat.
 * Aplikasi ini khusus Tata, jadi tidak ada halaman yang boleh diindeks.
 */
class SeoTest extends TestCase
{
    public function test_login_page_has_complete_seo_meta(): void
    {
        $html = $this->get('/admin/login')->assertOk()->getContent();

        $this->assertStringContainsString(' | ' . config('app.name') . '</title>', $html);
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{20,}"/', $html);
        $this->assertStringContainsString('<link rel="canonical"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('name="twitter:card"', $html);
        $this->assertStringContainsString('rel="manifest"', $html);
        $this->assertSame(1, substr_count($html, '<h1'), 'Halaman masuk harus punya tepat satu <h1>.');
        $this->assertStringContainsString('&copy; ' . now()->year . ' ' . config('app.name') . '. All rights reserved.', $html);
    }

    public function test_non_production_is_noindex_everywhere(): void
    {
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_production_robots_blocks_everything_when_there_are_no_public_pages(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $robots = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString("Disallow: /\n", $robots);
        $this->assertStringNotContainsString('Allow: /', $robots);
        $this->assertStringNotContainsString('Sitemap:', $robots);
    }

    public function test_production_robots_lists_sitemap_when_public_pages_exist(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['seo.sitemap' => [['path' => '/', 'changefreq' => 'monthly', 'priority' => '1.0']]]);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Allow: /')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /trips')
            ->assertSee('Sitemap: ');
    }

    public function test_private_pages_are_noindex_even_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_sitemap_is_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('xml', (string) $response->headers->get('Content-Type'));
        $this->assertNotFalse(simplexml_load_string($response->getContent()));
    }
}
