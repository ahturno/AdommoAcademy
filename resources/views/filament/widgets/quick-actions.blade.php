<x-filament-widgets::widget>
    <x-filament::section heading="Quick Actions" description="Jump straight to the everyday tasks">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($this->getActions() as $action)
                <x-filament::button
                    tag="a"
                    :href="$action['url']"
                    :icon="$action['icon']"
                    :color="$action['color']"
                    size="lg"
                    class="w-full justify-start"
                >
                    {{ $action['label'] }}
                </x-filament::button>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
