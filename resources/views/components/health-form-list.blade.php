@props(['healthForms', 'camp'])
@use('Carbon\Carbon')
{{-- Liste der Gesundheitsblätter mit Suche und Filter; Seite Gesundheitsblätter und Dashboard (Konekta). --}}
@php
    $isManager = Auth::user()->isManager();
    $columns = 'md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]';
@endphp
<div class="rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800" data-list data-sort-default="name asc">
    <div class="grid gap-3 border-b border-gray-200 p-4 dark:border-gray-700">
        <x-list.chips group="status" label="Status" :options="['all' => 'Alle', 'finished' => 'Ausgefüllt', 'open' => 'Offen']"/>
        <x-list.search placeholder="Suchen: Name, Code, Abteilung, Ort …"/>
    </div>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-200 px-4 py-2 text-xs font-semibold text-gray-500 md:grid {{ $columns }} dark:border-gray-700 dark:text-gray-400">
        <span class="md:hidden">Sortieren:</span>
        <x-list.sort key="name">Person</x-list.sort>
        <x-list.sort key="code" type="number">Code</x-list.sort>
        <x-list.sort key="birthday">Geburtsdatum</x-list.sort>
        <x-list.sort key="group">Abteilung · Ort</x-list.sort>
        <x-list.sort key="status">Status</x-list.sort>
        <span class="sr-only">Aktionen</span>
    </div>
    <ul class="divide-y divide-gray-200 dark:divide-gray-700">
        @forelse($healthForms as $healthForm)
            @php
                $group = $healthForm->group ? $healthForm->group['name'] : $healthForm['group_text'];
                $fullName = trim($healthForm['first_name'].' '.$healthForm['last_name']);
                $search = mb_strtolower(implode(' ', array_filter([$healthForm['nickname'], $fullName, $healthForm->code, $group, $healthForm['city']])));
                $birthday = $healthForm['birthday'] ? Carbon::parse($healthForm['birthday']) : null;
            @endphp
            <li class="grid gap-x-4 gap-y-1 px-4 py-3 {{ $columns }} md:items-center" data-list-item data-status="{{ $healthForm['finish'] ? 'finished' : 'open' }}" data-search="{{ $search }}"
                data-sort-name="{{ $healthForm['nickname'] ?: $fullName }}" data-sort-code="{{ $healthForm->code }}" data-sort-birthday="{{ $birthday?->format('Y-m-d') }}"
                data-sort-group="{{ implode(' ', array_filter([$group, $healthForm['city']])) }}" data-sort-status="{{ $healthForm['finish'] ? 'Ausgefüllt' : 'Offen' }}">
                <div class="min-w-0">
                    @if($isManager)
                        <a href="{{ route('healthforms.showOrEdit', $healthForm) }}" class="font-semibold text-blue-700 hover:underline dark:text-blue-400">{{ $healthForm['nickname'] ?: $fullName }}</a>
                    @else
                        <span class="font-semibold text-gray-900 dark:text-white">{{ $healthForm['nickname'] ?: $fullName }}</span>
                    @endif
                    @if($healthForm['nickname'] && $fullName)
                        <div class="text-sm text-gray-600 dark:text-gray-300">{{ $fullName }}</div>
                    @endif
                </div>
                <span class="text-sm text-gray-600 tabular-nums dark:text-gray-300"><span class="md:sr-only">Code&nbsp;</span>{{ $healthForm->code }}</span>
                <span class="text-sm text-gray-600 tabular-nums dark:text-gray-300">{{ $birthday?->format('d.m.Y') }}</span>
                <span class="text-sm text-gray-600 dark:text-gray-300">{{ implode(' · ', array_filter([$group, $healthForm['city']])) }}</span>
                <span>
                    @if($healthForm['finish'])
                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800 dark:bg-green-900/40 dark:text-green-300">Ausgefüllt</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">Offen</span>
                    @endif
                </span>
                <span class="md:text-right">
                    @if($isManager && $healthForm['finish'] && $camp['forms_finished'])
                        <form action="{{ route('healthforms.open', $healthForm) }}" method="POST" data-confirm="Gesundheitsblatt von {{ $healthForm['nickname'] ?: $fullName }} wieder zum Bearbeiten öffnen?">
                            @csrf
                            <button type="submit" class="rounded-md px-2 py-1 text-sm font-medium text-blue-700 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-gray-700">Öffnen</button>
                        </form>
                    @endif
                </span>
            </li>
        @empty
            <li class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">Noch keine Gesundheitsblätter in diesem Lager.</li>
        @endforelse
    </ul>
    <x-list.empty/>
</div>
