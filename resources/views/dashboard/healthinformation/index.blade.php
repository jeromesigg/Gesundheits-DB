@extends('layouts.layout')

@php
    $lightClasses = [
        'green' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'yellow' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-200',
        'red' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
    ];
    $dotClasses = ['green' => 'bg-green-600', 'yellow' => 'bg-yellow-400', 'red' => 'bg-red-600'];
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help"/>
    <div class="container-fluid pb-10">
        <div class="rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800" data-list data-sort-default="light desc">
            <div class="grid gap-3 border-b border-gray-200 p-4 dark:border-gray-700">
                <x-list.chips group="light" label="Beurteilung" :options="['all' => 'Alle', 'red' => 'Rot', 'yellow' => 'Gelb', 'green' => 'Grün', 'none' => 'Keine offene']"/>
                <x-list.search placeholder="Suchen: Code oder Name …"/>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-gray-200 px-4 py-2 text-xs font-semibold text-gray-500 md:grid md:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_minmax(0,1fr)] dark:border-gray-700 dark:text-gray-400">
                <span class="md:hidden">Sortieren:</span>
                <x-list.sort key="name">Person</x-list.sort>
                <x-list.sort key="light" type="number" first="desc">Beurteilung</x-list.sort>
                <x-list.sort key="open" type="number" first="desc">Interventionen</x-list.sort>
            </div>
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($rows as $row)
                    @php($light = $row['light']?->cssClass() ?? 'none')
                    <li class="grid gap-1 px-4 py-3 md:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_minmax(0,1fr)] md:items-center md:gap-4"
                        data-list-item data-light="{{ $light }}" data-search="{{ mb_strtolower($row['label']) }}"
                        data-sort-name="{{ $row['label'] }}" data-sort-light="{{ $row['light']?->value ?? 0 }}" data-sort-open="{{ $row['open'] }}">
                        <a href="{{ route('healthinformation.show', $row['healthInformation']) }}" class="font-semibold text-blue-700 hover:underline dark:text-blue-400">{{ $row['label'] }}</a>
                        <span>
                            @if($row['light'])
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lightClasses[$light] }}"><span class="h-2 w-2 rounded-full {{ $dotClasses[$light] }}"></span>{{ $row['light']->label() }}</span>
                            @else
                                <span class="text-sm text-gray-500 dark:text-gray-400">Keine offene Intervention</span>
                            @endif
                        </span>
                        <span class="text-sm text-gray-600 tabular-nums dark:text-gray-300">{{ $row['open'] }} offen von {{ $row['total'] }}</span>
                    </li>
                @empty
                    <li class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">Noch keine Gesundheitsblätter in diesem Lager.</li>
                @endforelse
            </ul>
            <x-list.empty/>
        </div>
    </div>
@endsection
