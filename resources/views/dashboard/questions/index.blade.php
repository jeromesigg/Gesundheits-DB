@extends('layouts.layout')

@php
    $card = 'rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800';
    $columns = 'md:grid-cols-[minmax(0,3fr)_minmax(0,1fr)_minmax(0,1fr)_10rem]';
    $buttonLink = 'rounded-md px-2 py-1 text-sm font-medium text-blue-700 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-gray-700';
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help"/>
    <div class="container-fluid pb-10">
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <section class="{{ $card }} p-4" aria-labelledby="create_question_title">
                <h2 id="create_question_title" class="mb-3 text-lg font-bold text-gray-900 dark:text-white">Neue Frage</h2>
                <x-forms.form :action="route('dashboard.questions.store')" accept-charset="UTF-8" method="POST" fullWidth=true>
                    <x-forms.container>
                        <x-forms.text label="Frage:" name="name" required=true/>
                    </x-forms.container>
                    <x-forms.container>
                        <x-forms.text label="Sortierung:" name="sortindex" type="number" required=true placeholder="0"/>
                    </x-forms.container>
                    <x-forms.container>
                        <x-forms.button type="submit" class="btn btn-primary">Frage erstellen</x-forms.button>
                    </x-forms.container>
                </x-forms.form>
            </section>

            <section class="{{ $card }} max-lg:order-first" aria-labelledby="question_list_title" data-list>
                <div class="grid gap-3 border-b border-gray-200 p-4 dark:border-gray-700">
                    <h2 id="question_list_title" class="text-lg font-bold text-gray-900 dark:text-white">Fragen des Lagers</h2>
                    <x-list.chips group="active" label="Status" default="active" :options="['active' => 'Aktiv', 'archived' => 'Archiviert', 'all' => 'Alle']"/>
                </div>
                <div class="hidden {{ $columns }} gap-4 border-b border-gray-200 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 md:grid dark:border-gray-700 dark:text-gray-400">
                    <span>Frage</span><span>Status</span><span>Sortierung</span><span class="sr-only">Aktionen</span>
                </div>
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($questions as $question)
                        <li class="grid gap-x-4 gap-y-1 px-4 py-3 {{ $columns }} md:items-center" data-list-item data-active="{{ $question->active ? 'active' : 'archived' }}" data-search="{{ mb_strtolower($question->name) }}">
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $question->name }}</span>
                            <span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $question->active ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ $question->active ? 'Aktiv' : 'Archiviert' }}</span>
                            </span>
                            <span class="text-sm text-gray-600 tabular-nums dark:text-gray-300"><span class="md:sr-only">Sortierung&nbsp;</span>{{ $question->sortindex }}</span>
                            <div class="flex flex-wrap gap-1">
                                <a href="{{ route('dashboard.questions.edit', $question) }}" class="{{ $buttonLink }}">Bearbeiten</a>
                                <form action="{{ route('dashboard.questions.destroy', $question) }}" method="POST" data-confirm="Frage «{{ $question->name }}» löschen?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" data-danger class="rounded-md px-2 py-1 text-sm font-medium text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-700">Löschen</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">Noch keine individuellen Fragen.</li>
                    @endforelse
                </ul>
                <x-list.empty/>
            </section>
        </div>
    </div>
@endsection
