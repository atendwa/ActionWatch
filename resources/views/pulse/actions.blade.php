@use('Atendwa\ActionWatch\Support\Megabytes')
<x-pulse::card :cols="$cols" :rows="$rows" :class="$class">
    <x-pulse::card-header
        name="Actions"
        x-bind:title="`Time: {{ number_format($time) }}ms; Run at: ${formatDate('{{ $runAt }}')};`"
        details="past {{ $this->periodForHumans() }}"
    >
        <x-slot:icon>
            <x-pulse::icons.rocket-launch />
        </x-slot:icon>
        <x-slot:actions>
            <x-pulse::select
                wire:model.live="orderBy"
                id="select-actions-order-by"
                label="Sort by"
                :options="['slowest' => 'slowest', 'average' => 'average', 'count' => 'count']"
                @change="loading = true"
            />
        </x-slot:actions>
    </x-pulse::card-header>

    <x-pulse::scroll :expand="$expand" wire:poll.5s="">
        @if ($figures['actions']->isEmpty())
            <x-pulse::no-results />
        @else
            <x-pulse::table>
                <colgroup>
                    <col width="100%" />
                    <col width="0%" />
                    <col width="0%" />
                    <col width="0%" />
                    <col width="0%" />
                    <col width="0%" />
                </colgroup>
                <x-pulse::thead>
                    <tr>
                        <x-pulse::th>Action</x-pulse::th>
                        <x-pulse::th class="text-right">Count</x-pulse::th>
                        <x-pulse::th class="text-right">Average</x-pulse::th>
                        <x-pulse::th class="text-right">Slowest</x-pulse::th>
                        <x-pulse::th class="text-right">Queries</x-pulse::th>
                        <x-pulse::th class="text-right">Memory</x-pulse::th>
                    </tr>
                </x-pulse::thead>
                <tbody>
                    @foreach ($figures['actions']->take(100) as $action)
                        <tr wire:key="{{ $action->key }}-spacer" class="h-2 first:h-0"></tr>
                        <tr wire:key="{{ $action->key }}-row">
                            <x-pulse::td class="max-w-[1px]">
                                <code
                                    class="block truncate text-xs text-gray-900 dark:text-gray-100"
                                    title="{{ $action->key }}"
                                >
                                    {{ $action->key }}
                                </code>
                                @if (isset($figures['failed'][$action->key]))
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        {{ number_format($figures['failed'][$action->key]) }} failed
                                    </p>
                                @endif
                            </x-pulse::td>
                            <x-pulse::td numeric class="font-bold text-gray-700 dark:text-gray-300">
                                {{ number_format($action->count) }}
                            </x-pulse::td>
                            <x-pulse::td numeric class="whitespace-nowrap text-gray-700 dark:text-gray-300">
                                {{ number_format($action->avg) }} ms
                            </x-pulse::td>
                            <x-pulse::td numeric class="whitespace-nowrap text-gray-700 dark:text-gray-300">
                                <strong>{{ number_format($action->max) ?: '<1' }}</strong> ms
                            </x-pulse::td>
                            <x-pulse::td numeric class="text-gray-700 dark:text-gray-300">
                                {{ number_format($figures['queries'][$action->key] ?? 0) }}
                            </x-pulse::td>
                            <x-pulse::td numeric class="whitespace-nowrap text-gray-700 dark:text-gray-300">
                                {{ Megabytes::format($figures['memory'][$action->key] ?? 0) }}
                            </x-pulse::td>
                        </tr>
                    @endforeach
                </tbody>
            </x-pulse::table>
        @endif

        @if ($figures['actions']->count() > 100)
            <div class="mt-2 text-center text-xs text-gray-400">Limited to 100 entries</div>
        @endif
    </x-pulse::scroll>
</x-pulse::card>
