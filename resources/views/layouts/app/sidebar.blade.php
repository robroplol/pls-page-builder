<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white">
        <flux:sidebar sticky collapsible class="border-e border-zinc-200 bg-deep-teal">
            <flux:sidebar.header>
                <flux:sidebar.brand :href="route('home')" name="PLS Page Builder" wire:navigate>
                    {{-- White tile so the teal mark stays visible on the Deep Teal sidebar. --}}
                    <x-slot name="logo" class="size-8 rounded-md bg-white p-1">
                        <x-app-logo-icon class="size-6" />
                    </x-slot>
                </flux:sidebar.brand>
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                {{-- Items sit directly in the nav: Flux hides every sidebar.group when the sidebar is collapsed. --}}
                <flux:sidebar.item icon="document-text" :href="route('home')" :current="request()->routeIs('home')" wire:navigate>
                    {{ __('My Pages') }}
                </flux:sidebar.item>
                @can('view-all-pages')
                    <flux:sidebar.item icon="document-duplicate" :href="route('pages.all')" :current="request()->routeIs('pages.all')" wire:navigate>
                        {{ __('All Pages') }}
                    </flux:sidebar.item>
                @endcan
                @can('manage-users')
                    <flux:sidebar.item icon="users" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')" wire:navigate>
                        {{ __('Users') }}
                    </flux:sidebar.item>
                @endcan
               {{--  <flux:sidebar.item icon="document-plus" :href="route('pages.create')" :current="request()->routeIs('pages.create')" wire:navigate>
                    {{ __('Create New Page') }}
                </flux:sidebar.item>--}}
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>


        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
        @stack('scripts')
        

        
    </body>
</html>
