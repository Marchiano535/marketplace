@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <header class="sticky top-0 z-40 border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold">
                    <x-app-logo-icon class="size-6" />
                    <span>Marketplace</span>
                </a>

                <nav class="flex items-center gap-4 text-sm">
                    <a href="{{ route('marketplace.index') }}" class="hover:text-accent">{{ __('Katalog') }}</a>
                    @auth
                        <a href="{{ route('settings.profile') }}" class="hover:text-accent">{{ auth()->user()->name }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <flux:button type="submit" variant="ghost" size="sm">{{ __('Logout') }}</flux:button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-accent">{{ __('Masuk') }}</a>
                        <flux:button :href="route('register')" size="sm" variant="primary">{{ __('Daftar') }}</flux:button>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-zinc-200 py-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </footer>
    </body>
</html>
