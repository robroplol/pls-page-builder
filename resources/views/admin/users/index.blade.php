<x-layouts::app :title="__('Users')">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-deep-teal">Users</h1>
            <a href="{{ route('admin.users.create') }}" class="mv-btn-primary">Invite User</a>
        </div>

        @include('partials.flash')

        <div class="bg-white rounded-lg shadow-md overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-white-teal border-b-2 border-green">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Name</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Role</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Pages</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-deep-teal uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach ($users as $user)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="text-sm font-semibold text-black-teal">
                                    {{ $user->name }}
                                    @if ($user->is(auth()->user()))
                                        <span class="ml-1 text-xs font-normal text-light-gray">(you)</span>
                                    @endif
                                </div>
                                <div class="text-sm text-light-gray">{{ $user->email }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="role-{{ $user->id }}" class="sr-only">Role for {{ $user->name }}</label>
                                    <select id="role-{{ $user->id }}" name="role" onchange="this.form.submit()"
                                        class="rounded border border-gray-300 bg-white px-2 py-1 text-sm text-black-teal focus:border-dark-teal focus:outline-none focus:ring-2 focus:ring-dark-teal">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button type="submit" class="mv-btn-outline mv-btn-sm">Save</button></noscript>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if ($user->hasPendingInvite())
                                    <span class="inline-block rounded-full bg-white-orange px-2 py-0.5 font-semibold text-ada-orange">Invite pending</span>
                                    <div class="mt-1 text-xs text-light-gray">Sent {{ $user->invited_at->diffForHumans() }}</div>
                                @else
                                    <span class="inline-block rounded-full bg-white-teal px-2 py-0.5 font-semibold text-dark-teal">Active</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-light-gray">{{ $user->pages_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if ($user->hasPendingInvite())
                                    <form method="POST" action="{{ route('admin.users.invite', $user) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="font-semibold text-dark-teal hover:text-deep-teal hover:underline mr-4">Resend invite</button>
                                    </form>
                                @endif
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-red-700 hover:underline"
                                            onclick="return confirm(@js("Delete {$user->name}?".($user->pages_count ? " Their {$user->pages_count} ".Str::plural('page', $user->pages_count).' will be moved to you.' : '')))">
                                            Delete
                                        </button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $users->links() }}
        </div>
    </div>
</x-layouts::app>
