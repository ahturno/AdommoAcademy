<x-filament-widgets::widget>
    <x-filament::section
        heading="Yearly Report Overview"
        description="Income & expense: all branches · Fee collection: {{ $this->getBranchLabel() }}"
    >
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <th class="py-2 pr-4 font-medium">Year</th>
                        <th class="py-2 pr-4 font-medium">Income</th>
                        <th class="py-2 pr-4 font-medium">Expense</th>
                        <th class="py-2 pr-4 font-medium">Fee Collection</th>
                        <th class="py-2 font-medium">Net</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->getYears() as $row)
                        <tr class="border-b border-gray-100 last:border-0 dark:border-white/5">
                            <td class="py-2 pr-4 font-semibold text-gray-900 dark:text-white">{{ $row['year'] }}</td>
                            <td class="py-2 pr-4 text-success-600 dark:text-success-400">Tk {{ number_format($row['income']) }}</td>
                            <td class="py-2 pr-4 text-danger-600 dark:text-danger-400">Tk {{ number_format($row['expense']) }}</td>
                            <td class="py-2 pr-4 text-primary-600 dark:text-primary-400">Tk {{ number_format($row['fee']) }}</td>
                            <td class="py-2 font-semibold {{ $row['net'] < 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-900 dark:text-white' }}">
                                Tk {{ number_format($row['net']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
