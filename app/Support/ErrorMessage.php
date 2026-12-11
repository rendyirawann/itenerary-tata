<?php

namespace App\Support;

use Throwable;

/**
 * Pesan error Bahasa Indonesia yang aman ditampilkan ke pengguna.
 *
 * Pesan 4xx dari abort(403, '...') milik developer ditampilkan apa adanya;
 * pesan bawaan framework (yang bisa membocorkan nama model, route, dsb.)
 * dan semua detail 5xx diganti pesan umum.
 */
class ErrorMessage
{
    /** Pesan bawaan framework yang tidak boleh diteruskan ke pengguna. */
    private const FRAMEWORK_PREFIXES = [
        'No query results',
        'The route',
        'CSRF token mismatch',
        'This action is unauthorized',
        'Too Many Attempts',
        'Unauthenticated',
        'The GET method',
        'The POST method',
        'The PUT method',
        'The PATCH method',
        'The DELETE method',
        'Invalid signature',
        'Not Found',
        'Forbidden',
    ];

    /** @var array<int, array{title: string, message: string}> */
    private const DEFAULTS = [
        400 => ['title' => 'Permintaan Tidak Valid', 'message' => 'Permintaan tidak dapat diproses. Periksa kembali alamat atau data yang dikirim.'],
        401 => ['title' => 'Perlu Masuk', 'message' => 'Silakan masuk terlebih dahulu untuk membuka halaman ini.'],
        403 => ['title' => 'Akses Ditolak', 'message' => 'Kamu tidak punya akses ke halaman ini.'],
        404 => ['title' => 'Halaman Tidak Ditemukan', 'message' => 'Halaman yang kamu cari tidak ada atau sudah dipindahkan.'],
        405 => ['title' => 'Metode Tidak Diizinkan', 'message' => 'Cara mengakses halaman ini tidak didukung. Coba kembali ke halaman sebelumnya.'],
        408 => ['title' => 'Waktu Habis', 'message' => 'Permintaan terlalu lama diproses. Periksa koneksi lalu coba lagi.'],
        413 => ['title' => 'File Terlalu Besar', 'message' => 'Ukuran file terlalu besar.'],
        419 => ['title' => 'Sesi Kedaluwarsa', 'message' => 'Sesi sudah kedaluwarsa karena halaman terlalu lama dibuka. Muat ulang halaman lalu coba lagi ya.'],
        422 => ['title' => 'Data Belum Sesuai', 'message' => 'Masih ada data yang belum sesuai. Cek lagi isiannya ya.'],
        429 => ['title' => 'Terlalu Banyak Permintaan', 'message' => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.'],
        500 => ['title' => 'Terjadi Kesalahan', 'message' => 'Maaf, terjadi kesalahan di server. Coba lagi beberapa saat lagi.'],
        502 => ['title' => 'Gateway Bermasalah', 'message' => 'Server sedang tidak dapat dihubungi. Coba lagi beberapa saat lagi.'],
        503 => ['title' => 'Sedang Perawatan', 'message' => 'Aplikasi sedang dalam perawatan singkat. Silakan kembali sebentar lagi.'],
        504 => ['title' => 'Server Terlalu Lama Merespons', 'message' => 'Server terlalu lama merespons. Coba lagi beberapa saat lagi.'],
    ];

    public static function title(int $status): string
    {
        return self::DEFAULTS[$status]['title'] ?? ($status >= 500 ? self::DEFAULTS[500]['title'] : 'Terjadi Masalah');
    }

    /**
     * @param  array<string, mixed>  $headers  header exception (untuk Retry-After)
     */
    public static function for(int $status, ?Throwable $e = null, array $headers = []): string
    {
        if ($status === 429) {
            $retry = (int) ($headers['Retry-After'] ?? 0);

            return $retry > 0
                ? "Terlalu banyak permintaan. Coba lagi dalam {$retry} detik."
                : self::DEFAULTS[429]['message'];
        }

        $custom = $e !== null ? trim($e->getMessage()) : '';

        if ($status < 500 && $custom !== '' && ! self::isFrameworkMessage($custom)) {
            return $custom;
        }

        return self::DEFAULTS[$status]['message']
            ?? ($status >= 500 ? self::DEFAULTS[500]['message'] : self::DEFAULTS[400]['message']);
    }

    private static function isFrameworkMessage(string $message): bool
    {
        foreach (self::FRAMEWORK_PREFIXES as $prefix) {
            if (str_starts_with($message, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
