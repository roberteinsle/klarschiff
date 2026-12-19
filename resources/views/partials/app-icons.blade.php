{{--
    Icons and home screen metadata, shared by every layout and the admin panel. Without the
    apple-touch-icon on a page, iOS draws a letter from the page title as the home screen icon.
--}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'Klarschiff') }}">
<meta name="application-name" content="{{ config('app.name', 'Klarschiff') }}">
