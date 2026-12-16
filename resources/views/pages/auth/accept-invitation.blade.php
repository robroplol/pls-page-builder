<x-layouts::auth :title="__('Set your password')">
    <div class="flex flex-col gap-6">
        @if ($valid)
            <x-auth-header :title="__('Set your password')" :description="__('Choose a password to finish setting up your account')" />

            <form method="POST" action="{{ route('invitation.store') }}" class="flex flex-col gap-6">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <flux:input
                    name="email"
                    :label="__('Email address')"
                    :value="old('email', $email)"
                    type="email"
                    required
                    readonly
                    autocomplete="email"
                />

                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autofocus
                    autocomplete="new-password"
                    :placeholder="__('Password')"
                    viewable
                />

                <flux:input
                    name="password_confirmation"
                    :label="__('Confirm password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Confirm password')"
                    viewable
                />

                <flux:button type="submit" variant="primary" class="w-full" data-test="accept-invitation-button">
                    {{ __('Set password and log in') }}
                </flux:button>
            </form>
        @else
            <x-auth-header
                :title="__('This invite link has expired')"
                :description="__('Invite links last 7 days and work only once. Ask an admin to send you a new one. If you already set your password, just log in.')"
            />

            <flux:button variant="primary" class="w-full" :href="route('login')" wire:navigate>
                {{ __('Go to log in') }}
            </flux:button>
        @endif
    </div>
</x-layouts::auth>
