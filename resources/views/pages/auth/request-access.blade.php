<x-layouts::auth :title="__('Request access')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Request access')" :description="__('Tell us who you are and an admin will get back to you')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('access-request.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <flux:textarea
                name="reason"
                :label="__('Why do you need access?')"
                rows="4"
                required
                :placeholder="__('Your team or role, and what you\'ll use the page builder for')"
            >{{ old('reason') }}</flux:textarea>

            {{-- Honeypot: hidden from people, bots fill it in. --}}
            <div class="hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <flux:button type="submit" variant="primary" class="w-full" data-test="request-access-button">
                {{ __('Send request') }}
            </flux:button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
