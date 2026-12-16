<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ filled($title ?? null) ? $title.' · ' : '' }}PLS Page Builder · Michigan Virtual</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
{{-- Legacy Tailwind 2 (the editor still uses a few of its classes). Loaded into a
     low-priority cascade layer, declared before the app CSS, so it only fills gaps:
     unlayered, its reset (input { padding: 0 }, a/button { color: inherit }) and
     utilities like .w-full overrode every Tailwind 4 / Flux class. --}}
<style>@import url("https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css") layer(legacy);</style>
  <!-- Quill Rich Text Editor CSS -->
  <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700" rel="stylesheet" />
<meta name="csrf-token" content="{{ csrf_token() }}">



@vite('resources/css/app.css')
@stack('styles')
{{-- @fluxAppearance removed: it switched Flux to dark mode from the OS setting, but the
     app is designed light-only (custom light backgrounds), so dark mode made text white. --}}
