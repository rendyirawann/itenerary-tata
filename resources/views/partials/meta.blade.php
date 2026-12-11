{{--
    Dipertahankan untuk layout panel admin lama (Metronic).
    Isinya sama dengan partials/seo + token CSRF.
--}}
@include('partials.seo')
<meta name="csrf-token" content="{{ csrf_token() }}" />
<meta name="csrf-refresh-url" content="{{ route('session.token') }}" />
