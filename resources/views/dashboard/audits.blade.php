@extends('layouts.layout')

@php
    $chip = 'rounded-full border-1 border-gray-300 px-3 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-100 aria-[current=true]:border-gray-900 aria-[current=true]:bg-gray-900 aria-[current=true]:text-white dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 dark:aria-[current=true]:border-white dark:aria-[current=true]:bg-white dark:aria-[current=true]:text-gray-900';
    $eventClasses = [
        'created' => ['dot' => 'bg-green-600', 'text' => 'text-green-800 dark:text-green-300'],
        'updated' => ['dot' => 'bg-blue-600', 'text' => 'text-blue-800 dark:text-blue-300'],
        'deleted' => ['dot' => 'bg-red-600', 'text' => 'text-red-800 dark:text-red-300'],
    ];
    $neutralEvent = ['dot' => 'bg-gray-400', 'text' => 'text-gray-700 dark:text-gray-300'];
    $filters = [
        'type' => ['label' => 'Art', 'current' => $type, 'options' => ['all' => 'Alle'] + $typeLabels],
        'event' => ['label' => 'Aktion', 'current' => $event, 'options' => ['all' => 'Alle'] + array_diff_key($eventLabels, ['restored' => true])],
    ];
    $query = array_filter(['type' => $type, 'event' => $event, 'q' => $search], fn ($value) => $value !== 'all' && $value !== '');
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help"/>
    <div class="container-fluid pb-10">
        <section class="rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800" aria-labelledby="audit_list_title">
            <div class="grid gap-3 border-b border-gray-200 p-4 dark:border-gray-700">
                <h2 id="audit_list_title" class="text-lg font-bold text-gray-900 dark:text-white">Änderungen in diesem Lager</h2>
                @foreach($filters as $name => $filter)
                    <nav class="flex flex-wrap items-center gap-1.5" aria-label="{{ $filter['label'] }}">
                        <span class="mr-1 w-14 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $filter['label'] }}</span>
                        @foreach($filter['options'] as $value => $text)
                            <a href="{{ route('dashboard.audits', array_filter([$name => $value] + $query, fn ($v) => $v !== 'all')) }}"
                               aria-current="{{ $filter['current'] === $value ? 'true' : 'false' }}" class="{{ $chip }}">{{ $text }}</a>
                        @endforeach
                    </nav>
                @endforeach
                <form method="GET" action="{{ route('dashboard.audits') }}" class="flex gap-2 sm:max-w-md" role="search">
                    @foreach(array_diff_key($query, ['q' => true]) as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <label for="audit_search" class="sr-only">Suchen</label>
                    <input type="search" id="audit_search" name="q" value="{{ $search }}" placeholder="Person oder Wert …" autocomplete="off"
                           class="block w-full rounded-lg border-1 border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400">
                    <button type="submit" class="rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800 dark:bg-blue-600 dark:hover:bg-blue-700">Suchen</button>
                </form>
            </div>

            @forelse($audits->groupBy(fn ($audit) => $audit->created_at->toDateString()) as $day => $dayAudits)
                @php
                    $date = \Illuminate\Support\Carbon::parse($day)->locale('de');
                @endphp
                <h3 class="border-b border-gray-200 bg-gray-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
                    {{ $date->isToday() ? 'Heute' : ($date->isYesterday() ? 'Gestern' : $date->isoFormat('dddd, D. MMMM YYYY')) }}
                </h3>
                <ol class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($dayAudits as $audit)
                        @php
                            $colors = $eventClasses[$audit->event] ?? $neutralEvent;
                            $old = $audit->old_values ?? [];
                            $new = $audit->new_values ?? [];
                            $fields = array_keys($old + $new);
                        @endphp
                        <li class="relative py-3 pl-10 pr-4" data-audit="{{ $audit->id }}">
                            <span class="absolute left-4 top-4.5 h-2.5 w-2.5 rounded-full {{ $colors['dot'] }}" aria-hidden="true"></span>
                            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
                                <p class="mb-0 text-sm">
                                    <span class="font-semibold {{ $colors['text'] }}">{{ $eventLabels[$audit->event] ?? $audit->event }}</span>
                                    <span class="text-gray-400" aria-hidden="true">·</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ $classLabels[$audit->auditable_type] ?? class_basename($audit->auditable_type) }}</span>
                                    <span class="text-gray-500 dark:text-gray-400">{{ $audit->auditable_id }}</span>
                                </p>
                                <p class="mb-0 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $audit->user?->username ?? 'System' }} · <time datetime="{{ $audit->created_at->toIso8601String() }}">{{ $audit->created_at->format('H:i') }}</time>
                                </p>
                            </div>
                            @if($fields)
                                <dl class="mb-0 mt-2 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[minmax(0,12rem)_minmax(0,1fr)]">
                                    @foreach($fields as $field)
                                        <dt class="truncate font-mono text-xs leading-6 text-gray-500 dark:text-gray-400" title="{{ $field }}">{{ $field }}</dt>
                                        <dd class="mb-1 flex min-w-0 flex-wrap items-center gap-x-2 text-gray-900 sm:mb-0 dark:text-gray-100">
                                            @if($audit->event === 'updated')
                                                <del class="text-red-700 decoration-red-400 dark:text-red-400"><span class="sr-only">alt: </span><x-audit.value :field="$field" :value="$old[$field] ?? null"/></del>
                                                <span class="text-gray-400" aria-hidden="true">→</span>
                                                <ins class="text-green-800 no-underline dark:text-green-300"><span class="sr-only">neu: </span><x-audit.value :field="$field" :value="$new[$field] ?? null"/></ins>
                                            @else
                                                <x-audit.value :field="$field" :value="array_key_exists($field, $new) ? $new[$field] : $old[$field]"/>
                                            @endif
                                        </dd>
                                    @endforeach
                                </dl>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @empty
                <p class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $query ? 'Keine Änderungen für diesen Filter.' : 'Noch keine Änderungen in diesem Lager.' }}</p>
            @endforelse

            @if($audits->hasPages())
                <nav class="flex items-center justify-between gap-2 border-t border-gray-200 p-4 text-sm dark:border-gray-700" aria-label="Seiten">
                    @if($audits->onFirstPage())
                        <span class="rounded-lg border-1 border-gray-200 px-3 py-1.5 text-gray-400 dark:border-gray-700">‹ Neuere</span>
                    @else
                        <a href="{{ $audits->previousPageUrl() }}" rel="prev" class="rounded-lg border-1 border-gray-300 px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">‹ Neuere</a>
                    @endif
                    <span class="text-gray-500 dark:text-gray-400">Seite {{ $audits->currentPage() }} von {{ $audits->lastPage() }}</span>
                    @if($audits->hasMorePages())
                        <a href="{{ $audits->nextPageUrl() }}" rel="next" class="rounded-lg border-1 border-gray-300 px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Ältere ›</a>
                    @else
                        <span class="rounded-lg border-1 border-gray-200 px-3 py-1.5 text-gray-400 dark:border-gray-700">Ältere ›</span>
                    @endif
                </nav>
            @endif
        </section>
    </div>
@endsection
