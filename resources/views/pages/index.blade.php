<x-layouts::app :title="$heading">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-deep-teal">{{ $heading }}</h1>
            <a href="{{ route('pages.create') }}" class="mv-btn-primary">
                Create New Page
            </a>
        </div>

        @include('partials.flash')

        @if($pages->isEmpty())
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <p class="text-light-gray mb-4">{{ $showOwner ? 'Nobody has created a page yet.' : 'You haven\'t created any pages yet.' }}</p>
                <a href="{{ route('pages.create') }}" class="mv-btn-primary inline-block">
                    Create Your First Page
                </a>
            </div>
        @else
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-white-teal border-b-2 border-green">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Title</th>
                            @if($showOwner)
                                <th class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Owner</th>
                            @endif
                            <th class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Last Modified</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($pages as $page)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-black-teal">{{ $page->title }}</div>
                                    <div class="text-sm text-light-gray">{{ $page->slug }}</div>
                                </td>
                                @if($showOwner)
                                    <td class="px-6 py-4 text-sm text-black-teal">
                                        @if($page->user_id === auth()->id())
                                            You
                                        @elseif($page->user)
                                            {{ $page->user->name }}
                                        @else
                                            <span class="italic text-light-gray">No owner</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-6 py-4 text-light-gray">
                                    {{ $page->updated_at->diffForHumans() }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ route('pages.edit', $page) }}" class="font-semibold text-dark-teal hover:text-deep-teal hover:underline mr-4">
                                        Edit
                                    </a>
                                    <form action="{{ route('pages.destroy', $page) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-red-700 hover:underline" onclick="return confirm('Delete this page?')">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $pages->links() }}
            </div>
        @endif
    </div>
</x-layouts::app>