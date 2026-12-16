<x-layouts::app :title="__('Invite User')">
    <div class="p-6 max-w-xl">
        <a href="{{ route('admin.users.index') }}" class="font-semibold text-dark-teal hover:text-deep-teal hover:underline">
            ← Back to Users
        </a>

        <h1 class="mt-4 mb-2 text-3xl font-bold text-deep-teal">Invite User</h1>
        <p class="mb-6 text-light-gray">They'll get an email with a link to set their password. The link lasts 7 days.</p>

        <form method="POST" action="{{ route('admin.users.store') }}" class="flex flex-col gap-6 rounded-lg bg-white p-6 shadow-md">
            @csrf

            <flux:input name="name" :label="__('Name')" :value="old('name', $name)" type="text" required autofocus autocomplete="off" />

            <flux:input name="email" :label="__('Email address')" :value="old('email', $email)" type="email" required autocomplete="off" />

            <flux:radio.group name="role" :label="__('Role')">
                @foreach ($roles as $role)
                    <flux:radio
                        :value="$role->value"
                        :label="$role->label()"
                        :description="$role->description()"
                        :checked="old('role', \App\Enums\Role::Editor->value) === $role->value"
                    />
                @endforeach
            </flux:radio.group>

            <div class="flex justify-end">
                <button type="submit" class="mv-btn-primary" data-test="invite-user-button">Send invite</button>
            </div>
        </form>
    </div>
</x-layouts::app>
