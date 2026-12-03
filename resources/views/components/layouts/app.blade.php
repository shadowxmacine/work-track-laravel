<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? "$title - " : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell">
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <x-layout.sidebar />

    <div class="app-main">
        <x-layout.navbar :title="$title ?? 'Dashboard'" />

        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto page-enter">
            <x-ui.alert />
            {{ $slot }}
        </main>
    </div>

    <x-ui.file-preview-modal />
    <x-ui.empty-guide-modal />
</body>
</html>
