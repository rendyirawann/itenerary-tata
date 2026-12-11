<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Tests\TestCase;

/**
 * Halaman error mandiri (tanpa Vite/DB) dan format error JSON.
 */
class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Route sementara khusus pengujian.
        Route::middleware('web')->group(function () {
            Route::get('/_test/forbidden', fn () => abort(403, 'Trip ini bukan milikmu.'));
            Route::get('/_test/crash', fn () => throw new RuntimeException('detail rahasia server'));
            Route::get('/_test/unprocessable', fn () => throw ValidationException::withMessages(['title' => 'Judul wajib diisi.']));
            Route::get('/_test/limited', fn () => abort(429, '', ['Retry-After' => 42]));
            Route::get('/_test/bad-id', fn () => throw new QueryException(
                'pgsql',
                'select * from users where id = ?',
                ['bukan-uuid'],
                // PDO menyimpan SQLSTATE sebagai string di $code; tiru perilakunya.
                new class('SQLSTATE[22P02]: Invalid text representation') extends PDOException
                {
                    protected $code = '22P02';
                },
            ));
        });
    }

    public function test_404_page_is_indonesian_standalone_and_noindex(): void
    {
        $response = $this->get('/halaman-yang-tidak-ada');

        $response->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('noindex, nofollow', false)
            ->assertDontSee('/build/assets/', false)
            ->assertSee('All rights reserved.');
    }

    public function test_4xx_pages_show_the_abort_message(): void
    {
        $this->get('/_test/forbidden')->assertForbidden()->assertSee('Trip ini bukan milikmu.');
    }

    public function test_5xx_pages_never_leak_exception_details(): void
    {
        config(['app.debug' => false]);

        $this->get('/_test/crash')
            ->assertStatus(500)
            ->assertSee('Terjadi Kesalahan')
            ->assertDontSee('detail rahasia server');
    }

    public function test_id_dengan_format_salah_menjadi_404_bukan_500(): void
    {
        $this->get('/_test/bad-id')->assertNotFound();
        $this->getJson('/_test/bad-id')->assertNotFound()->assertJsonPath('status', 'error');
    }

    public function test_429_page_mentions_retry_after(): void
    {
        $this->get('/_test/limited')->assertStatus(429)->assertSee('42 detik');
    }

    public function test_json_errors_use_a_consistent_shape(): void
    {
        $this->getJson('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertJsonStructure(['status', 'message'])
            ->assertJsonPath('status', 'error');

        $this->getJson('/_test/unprocessable')
            ->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.title.0', 'Judul wajib diisi.');

        config(['app.debug' => false]);
        $this->getJson('/_test/crash')
            ->assertStatus(500)
            ->assertJsonMissing(['message' => 'detail rahasia server']);
    }

    public function test_validation_errors_on_web_redirect_back_with_errors(): void
    {
        $this->from('/')->get('/_test/unprocessable')
            ->assertRedirect('/')
            ->assertSessionHasErrors('title');
    }

    public function test_every_documented_error_view_renders(): void
    {
        foreach ([400, 401, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504] as $code) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString((string) $code, $html, "Error {$code}");
            $this->assertStringContainsString('noindex, nofollow', $html);
        }
    }
}
