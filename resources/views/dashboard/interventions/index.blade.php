@extends('layouts.layout')

@php
    $chipClass = 'rounded-full border-1 border-gray-300 px-3 py-1 text-xs font-semibold text-gray-600 aria-pressed:border-gray-900 aria-pressed:bg-gray-900 aria-pressed:text-white dark:border-gray-600 dark:text-gray-300 dark:aria-pressed:border-white dark:aria-pressed:bg-white dark:aria-pressed:text-gray-900';
    $statusFilters = ['open' => ['Offen', $openCount], 'closed' => ['Abgeschlossen', $cases->count() - $openCount], 'all' => ['Alle', $cases->count()]];
    $lightFilters = ['all' => 'Alle Farben', 'red' => 'Rot', 'yellow' => 'Gelb', 'green' => 'Grün'];
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help"/>
    <div class="container-fluid pb-10">
        @if($cases->isNotEmpty())
            <div class="mb-4 grid gap-3 rounded-lg border-1 border-gray-200 bg-(--background-card) p-4 dark:border-gray-700 dark:bg-gray-800" id="intervention_filters">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Status" id="status_filter" data-default="{{ $openCount > 0 ? 'open' : 'all' }}">
                        @foreach($statusFilters as $filterKey => [$filterLabel, $filterCount])
                            <button type="button" data-filter="{{ $filterKey }}" aria-pressed="{{ $filterKey === 'all' ? 'true' : 'false' }}" class="{{ $chipClass }}">{{ $filterLabel }} <span class="tabular-nums">{{ $filterCount }}</span></button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Dringlichkeit" id="light_filter">
                        @foreach($lightFilters as $filterKey => $filterLabel)
                            <button type="button" data-filter="{{ $filterKey }}" aria-pressed="{{ $filterKey === 'all' ? 'true' : 'false' }}" class="{{ $chipClass }}">{{ $filterLabel }}</button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="intervention_search" class="sr-only">Suchen</label>
                    <input type="search" id="intervention_search" placeholder="Suchen: Code, Name, Symptom, Massnahme …" autocomplete="off"
                           class="block w-full rounded-lg border-1 border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 sm:max-w-md dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400">
                </div>
            </div>
        @endif

        <div class="grid gap-3" id="history_list">
            @forelse($cases as $case)
                <x-intervention-case :case="$case" :healthinformation="$case->health_information" :person="$people[$case->health_information_id]"/>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">Noch keine Interventionen erfasst.</p>
            @endforelse
            <p class="hidden text-sm text-gray-500 dark:text-gray-400" id="history_empty">Keine Interventionen für diesen Filter.</p>
        </div>
    </div>

    <dialog id="image_dialog" class="m-auto max-w-[min(90vw,48rem)] rounded-lg p-0 backdrop:bg-black/60">
        <img src="" alt="Bild in voller Grösse" id="image_dialog_img" class="block max-h-[85vh] max-w-full">
    </dialog>
@endsection

@push('scripts')
    <script type="module">
        const statusFilter = document.getElementById('status_filter');
        const lightFilter = document.getElementById('light_filter');
        const search = document.getElementById('intervention_search');
        const state = { status: statusFilter?.dataset.default ?? 'all', light: 'all', text: '' };

        const apply = () => {
            let visible = 0;
            document.querySelectorAll('.intervention-case').forEach((card) => {
                const closed = card.dataset.closed === '1';
                const show = (state.status === 'all' || (state.status === 'closed') === closed)
                    && (state.light === 'all' || card.dataset.light === state.light)
                    && (state.text === '' || card.dataset.search.includes(state.text));
                card.hidden = !show;
                visible += show ? 1 : 0;
            });
            document.getElementById('history_empty').classList.toggle('hidden', visible > 0 || !statusFilter);
            statusFilter?.querySelectorAll('[data-filter]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.filter === state.status)));
            lightFilter?.querySelectorAll('[data-filter]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.filter === state.light)));
        };

        const onChip = (key) => (event) => {
            const button = event.target.closest('[data-filter]');
            if (button) {
                state[key] = button.dataset.filter;
                if (key === 'light' && state.light !== 'all' && state.status === 'closed') {
                    state.status = 'open';
                }
                apply();
            }
        };
        statusFilter?.addEventListener('click', onChip('status'));
        lightFilter?.addEventListener('click', onChip('light'));
        search?.addEventListener('input', () => {
            state.text = search.value.trim().toLowerCase();
            apply();
        });
        apply();

        const dialog = document.getElementById('image_dialog');
        document.getElementById('history_list').addEventListener('click', (event) => {
            const button = event.target.closest('.intervention-image');
            if (button) {
                document.getElementById('image_dialog_img').src = button.querySelector('img').src;
                dialog.showModal();
            }
        });
        dialog.addEventListener('click', () => dialog.close());
    </script>
@endpush
