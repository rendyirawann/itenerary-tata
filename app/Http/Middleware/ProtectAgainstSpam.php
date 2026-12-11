<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Perlindungan spam untuk form publik (komponen <x-antispam />):
 *
 *  1. Honeypot — input tersembunyi yang hanya diisi bot. Ditolak diam-diam:
 *     bot dikembalikan ke form tanpa petunjuk apa pun.
 *  2. Jebakan waktu — form dikirim < N detik setelah dibuka (bot). Manusia
 *     yang kebetulan sangat cepat hanya diminta mengirim ulang.
 *  3. Cloudflare Turnstile — hanya bila TURNSTILE_ENABLED=true.
 */
class ProtectAgainstSpam
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $field = (string) config('security.spam.honeypot_field', 'website');

        if (filled($request->input($field))) {
            return $this->reject($request, 'honeypot');
        }

        $startedAt = $this->startedAt($request);

        if ($startedAt === null) {
            return $this->reject($request, 'token waktu tidak valid');
        }

        if (now()->getTimestamp() - $startedAt < (int) config('security.spam.min_seconds', 3)) {
            $this->log($request, 'terlalu cepat');

            return back()
                ->withInput($request->except(['password', 'password_confirmation', '_ts', $field]))
                ->with('error', 'Sebentar ya, coba kirim sekali lagi.');
        }

        if (config('security.turnstile.enabled') && ! $this->passesTurnstile($request)) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => 'Verifikasi keamanan gagal. Coba lagi ya.']);
        }

        // Jangan teruskan field anti-spam ke controller / validasi.
        $request->request->remove($field);
        $request->request->remove('_ts');

        return $next($request);
    }

    private function startedAt(Request $request): ?int
    {
        try {
            $value = decrypt((string) $request->input('_ts'));
        } catch (DecryptException) {
            return null;
        }

        return is_int($value) ? $value : null;
    }

    private function passesTurnstile(Request $request): bool
    {
        $token = (string) $request->input('cf-turnstile-response');

        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('security.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);
        } catch (\Throwable) {
            // Cloudflare tidak terjangkau: jangan kunci pengguna sungguhan.
            return true;
        }

        return (bool) $response->json('success', false);
    }

    private function reject(Request $request, string $reason): Response
    {
        $this->log($request, $reason);

        // Diam-diam: tampil seperti biasa, tanpa pesan yang bisa dipelajari bot.
        return back()->withInput($request->only('email', 'name'));
    }

    private function log(Request $request, string $reason): void
    {
        Log::channel('security')->notice('Form publik ditolak anti-spam', [
            'reason' => $reason,
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);
    }
}
