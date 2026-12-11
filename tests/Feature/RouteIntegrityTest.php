<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Tests\TestCase;

class RouteIntegrityTest extends TestCase
{
    /**
     * Setiap route yang menunjuk ke Controller@method harus punya method-nya,
     * supaya tidak ada URL yang bisa dibuka tapi berujung error 500.
     */
    public function test_setiap_route_menunjuk_ke_method_controller_yang_ada(): void
    {
        $missing = collect(app('router')->getRoutes()->getRoutes())
            ->map(fn (Route $route) => $route->getActionName())
            ->filter(fn (string $action) => str_contains($action, '@'))
            ->reject(function (string $action) {
                [$class, $method] = explode('@', $action);

                return ! class_exists($class) || method_exists($class, $method);
            })
            ->values()
            ->all();

        $this->assertSame([], $missing, 'Route menunjuk ke method yang tidak ada.');
    }
}
