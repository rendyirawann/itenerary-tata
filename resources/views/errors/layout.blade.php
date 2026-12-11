{{--
    Layout halaman error MANDIRI: CSS inline, logo SVG inline, tanpa @vite,
    tanpa query database, tanpa auth — tetap tampil walau aset/DB bermasalah.

    Dipakai: @include('errors.layout', ['code' => 404])
    4xx menampilkan pesan abort() (bila bukan pesan bawaan framework);
    5xx selalu pesan umum agar detail server tidak bocor.
--}}
@php
    $code = (int) ($code ?? 500);
    $headers = isset($exception) && method_exists($exception, 'getHeaders') ? $exception->getHeaders() : [];
    $title = \App\Support\ErrorMessage::title($code);
    $message = \App\Support\ErrorMessage::for($code, $exception ?? null, $headers);
    $appName = config('app.name', 'Itenerary Tata');
    $emoji = match (true) {
        $code === 404 => '🧭',
        $code === 403, $code === 401 => '🔒',
        $code === 419 => '⏳',
        $code === 429 => '🐢',
        $code === 503 => '🛠️',
        $code >= 500 => '🥺',
        default => '🤔',
    };
    $reload = in_array($code, [408, 419, 429, 500, 502, 503, 504], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#DB2777" />
    <title>{{ $code }} — {{ $title }} | {{ $appName }}</title>
    <link rel="icon" href="/favicon.ico" sizes="48x48" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="apple-touch-icon" href="/apple-touch-icon.png" />
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html{-webkit-text-size-adjust:100%}
        body{margin:0;min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;
            padding:calc(env(safe-area-inset-top) + 24px) 20px calc(env(safe-area-inset-bottom) + 24px);
            font-family:'Nunito',ui-rounded,-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#3b1029;
            background:#fff radial-gradient(circle at 0 0,#fce7f3,transparent 45%),radial-gradient(circle at 100% 100%,#fdf2f8,transparent 45%)}
        .card{width:100%;max-width:440px;text-align:center;background:#fff;border:1px solid #fce7f3;border-radius:32px;
            padding:36px 28px;box-shadow:0 1px 2px rgb(219 39 119 / .06),0 18px 40px -16px rgb(190 24 93 / .35)}
        .logo{display:inline-block;border-radius:20px;box-shadow:0 12px 28px -12px rgb(190 24 93 / .55)}
        .code{margin:22px 0 0;font-size:64px;line-height:1;font-weight:900;letter-spacing:-.03em;
            background:linear-gradient(90deg,#f472b6,#be185d);-webkit-background-clip:text;background-clip:text;color:transparent}
        h1{margin:10px 0 6px;font-size:22px;font-weight:900;color:#500724}
        p{margin:0;font-size:16px;line-height:1.55;color:#8a5a73}
        .emoji{font-size:28px;margin-top:6px}
        .actions{display:flex;flex-direction:column;gap:10px;margin-top:26px}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:12px 18px;border-radius:16px;
            font:inherit;font-size:15px;font-weight:800;text-decoration:none;border:0;cursor:pointer}
        .btn-primary{background:#db2777;color:#fff;box-shadow:0 14px 30px -14px rgb(190 24 93 / .6)}
        .btn-soft{background:#fdf2f8;color:#be185d}
        .btn:active{transform:scale(.97)}
        .btn:focus-visible{outline:2px solid #f472b6;outline-offset:2px}
        footer{margin-top:26px;font-size:12px;color:#8a5a73}
        .heart{color:#ec4899}
    </style>
</head>
<body>
    <main class="card">
        <span class="logo"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="72" height="72" aria-hidden="true" focusable="false">
              <defs>
                <linearGradient id="it-bg" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#F472B6"/>
                  <stop offset="1" stop-color="#DB2777"/>
                </linearGradient>
              </defs>
              <rect width="512" height="512" rx="116" fill="url(#it-bg)"/>
              <path d="M256 92C186 92 132 146 132 214c0 89 101 183 115 195a14 14 0 0 0 18 0c14-12 115-106 115-195 0-68-54-122-124-122Z" fill="#fff"/>
              <g transform="translate(190.4 145) scale(5.47)"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="#DB2777"/></g>
              <g transform="translate(376 74) scale(2.4)" opacity=".95"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="#fff"/></g>
              <g transform="translate(74 360) scale(1.7)" opacity=".75"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="#fff"/></g>
              <g transform="translate(410 330) scale(1.15)" opacity=".6"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="#fff"/></g>
            </svg></span>
        <div class="code">{{ $code }}</div>
        <div class="emoji" aria-hidden="true">{{ $emoji }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>

        <div class="actions">
            @if ($reload)
                <a class="btn btn-primary" href="{{ request()->fullUrl() }}">Muat ulang halaman</a>
                <a class="btn btn-soft" href="/trips">Ke daftar trip</a>
            @elseif ($code === 401)
                <a class="btn btn-primary" href="/admin/login">Masuk</a>
                <a class="btn btn-soft" href="/">Ke beranda</a>
            @else
                <a class="btn btn-primary" href="/trips">Ke daftar trip</a>
                <a class="btn btn-soft" href="/" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
            @endif
        </div>

        <footer>Dibuat dengan <span class="heart">&hearts;</span> &middot; &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</footer>
    </main>
</body>
</html>
