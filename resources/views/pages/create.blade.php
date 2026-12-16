<x-layouts::app :title="__('Create Page')">
    <div class="p-4">
        <div class="mb-4 flex justify-between items-center">
            <a href="{{ route('home') }}" class="font-semibold text-dark-teal hover:text-deep-teal hover:underline">
                ← Back to All Pages
            </a>
            <button id="save-page" class="mv-btn-primary">
                Create Page
            </button>
        </div>

        @include('pages.editor')
    </div>

    @push('scripts')
    <script>
        window.editorMode = 'create';
        window.pageData = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('save-page')?.addEventListener('click', function() {
                saveToServer(null, true);
            });
        });
    </script>
    @endpush
</x-layouts::app>