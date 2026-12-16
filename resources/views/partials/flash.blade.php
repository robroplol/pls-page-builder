@if (session('success'))
    <div class="bg-white-teal border-l-4 border-green text-black-teal px-4 py-3 rounded mb-4" role="status">
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="bg-white-orange border-l-4 border-ada-orange text-black-teal px-4 py-3 rounded mb-4" role="alert">
        {{ session('error') }}
    </div>
@endif
