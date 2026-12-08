{{-- Favicons and Apple touch icons: the uploaded app icon (see the admin settings) or the defaults. --}}
@php($pwa = app(App\Settings\PwaSettings::class))
@if ($pwa->iconUrl('icon-192.png'))
    @foreach ([16, 32] as $size)
        <link rel="icon" type="image/png" sizes="{{ $size }}x{{ $size }}" href="{{ $pwa->iconUrl("favicon-{$size}.png") }}">
    @endforeach
    <link rel="icon" type="image/png" sizes="192x192" href="{{ $pwa->iconUrl('icon-192.png') }}">

    @foreach ([180, 167, 152, 120] as $size)
        <link rel="apple-touch-icon" sizes="{{ $size }}x{{ $size }}" href="{{ $pwa->iconUrl("apple-touch-icon-{$size}.png") }}">
    @endforeach
@else
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
@endif
