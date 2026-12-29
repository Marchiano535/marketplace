@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title ? $title.' - Admin' : 'Admin Panel'])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <header class="border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <a href="{{ route('admin.dashboard') }}" class="font-semibold">Admin Panel</a>
                    <nav class="flex items-center gap-4 text-sm">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-accent">{{ __('Dashboard') }}</a>
                    </nav>
                </div>
                @auth('admin')
                    <div class="flex items-center gap-4 text-sm">
                        <span>{{ auth('admin')->user()->full_name }}</span>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <flux:button type="submit" variant="ghost" size="sm">{{ __('Logout') }}</flux:button>
                        </form>
                    </div>
                @endauth
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>
    </body>
</html>
