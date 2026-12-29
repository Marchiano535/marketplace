<x-layouts.admin title="Dashboard">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">{{ __('Total Produk') }}</div>
            <div class="mt-1 text-2xl font-semibold">{{ $totalProducts }}</div>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">{{ __('Total Pesanan') }}</div>
            <div class="mt-1 text-2xl font-semibold">{{ $totalOrders }}</div>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">{{ __('Total Pengguna') }}</div>
            <div class="mt-1 text-2xl font-semibold">{{ $totalCustomers }}</div>
        </div>
        <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">{{ __('Menunggu Pembayaran') }}</div>
            <div class="mt-1 text-2xl font-semibold">{{ $pendingOrders }}</div>
        </div>
    </div>
</x-layouts.admin>
