@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title ?? 'Seller Center'])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <div class="flex min-h-screen">
            <aside class="hidden w-64 shrink-0 border-e border-zinc-200 bg-white p-4 lg:block dark:border-zinc-700 dark:bg-zinc-800">
                <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2 font-semibold">
                    <x-app-logo-icon class="size-6" />
                    <span>Seller Center</span>
                </a>
                <flux:navlist>
                    <flux:navlist.item icon="home" href="#">{{ __('Dashboard') }}</flux:navlist.item>
                    <flux:navlist.item icon="cube" href="#">{{ __('Produk') }}</flux:navlist.item>
                    <flux:navlist.item icon="shopping-bag" href="#">{{ __('Pesanan') }}</flux:navlist.item>
                    <flux:navlist.item icon="banknotes" href="#">{{ __('Saldo') }}</flux:navlist.item>
                </flux:navlist>
            </aside>

            <div class="flex-1">
                <header class="flex h-16 items-center justify-between border-b border-zinc-200 bg-white px-6 dark:border-zinc-700 dark:bg-zinc-800">
                    <h1 class="font-semibold">{{ $title ?? 'Seller Center' }}</h1>
                    <a href="{{ route('home') }}" class="text-sm hover:text-accent">{{ __('Lihat Toko') }}</a>
                </header>
                <main class="p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
