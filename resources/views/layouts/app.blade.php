<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="mv-gradient-bg">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
