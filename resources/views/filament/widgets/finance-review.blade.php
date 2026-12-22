@php $totals = $this->getTotals(); @endphp

<x-filament-widgets::widget>
    <x-filament::section
        heading="Finance Review"
        description="Income & expense: all branches · Fee collection: {{ $totals['branch'] }}"
    >
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>

        <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                <p class="text-xs text-gray-500 dark:text-gray-400">Income</p>
                <p class="text-lg font-semibold text-success-600 dark:text-success-400">Tk {{ number_format($totals['income']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                <p class="text-xs text-gray-500 dark:text-gray-400">Expense</p>
                <p class="text-lg font-semibold text-danger-600 dark:text-danger-400">Tk {{ number_format($totals['expense']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                <p class="text-xs text-gray-500 dark:text-gray-400">Fee Collection</p>
                <p class="text-lg font-semibold text-primary-600 dark:text-primary-400">Tk {{ number_format($totals['fee']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                <p class="text-xs text-gray-500 dark:text-gray-400">Net (Income + Fee − Expense)</p>
                <p class="text-lg font-semibold {{ $totals['net'] < 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-900 dark:text-white' }}">
                    Tk {{ number_format($totals['net']) }}
                </p>
            </div>
        </div>

        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">{{ $totals['from'] }} — {{ $totals['to'] }}</p>
    </x-filament::section>
</x-filament-widgets::widget>
