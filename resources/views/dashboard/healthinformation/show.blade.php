@extends('layouts.layout')

@use('App\Enums\TrafficLight')
@use('Carbon\Carbon')

@php
    $isEdit = isset($intervention['id']);
    $isFollowUp = isset($intervention['intervention_master_id']) || old('intervention_master_id');
    $isClosed = isset($intervention['date_close']) && ! $intervention['to_close'];
    $openCount = $cases->whereNull('date_close')->count();
    $selectedLight = (int) old('health_status_id', $intervention['health_status_id']?->value ?? TrafficLight::Green->value);
    $masterOptions = collect($intervention_masters)->except('');
    $lightClasses = [
        'green' => ['dot' => 'bg-green-600', 'pill' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300', 'ring' => 'peer-checked:border-green-600 peer-checked:bg-green-50 dark:peer-checked:bg-green-900/30'],
        'yellow' => ['dot' => 'bg-yellow-400', 'pill' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-200', 'ring' => 'peer-checked:border-yellow-400 peer-checked:bg-yellow-50 dark:peer-checked:bg-yellow-900/30'],
        'red' => ['dot' => 'bg-red-600', 'pill' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300', 'ring' => 'peer-checked:border-red-600 peer-checked:bg-red-50 dark:peer-checked:bg-red-900/30'],
    ];
    $inputClass = 'block w-full rounded-lg border-1 border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400';
    $labelClass = 'mb-1 block text-sm font-medium text-gray-900 dark:text-white';
    $sectionLabel = 'text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400';
    $buttonSecondary = 'inline-flex items-center gap-2 rounded-lg border-1 border-gray-300 bg-(--background-card) px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-700';
    $buttonLink = 'rounded-md px-2 py-1 text-sm font-medium text-blue-700 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-gray-700';
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help" :subtitle="$subtitle"/>
    <div class="container-fluid pb-10">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2 text-sm" id="intervention_counts">
                <span class="rounded-full bg-gray-100 px-3 py-1 font-medium text-gray-800 dark:bg-gray-700 dark:text-gray-200">{{ $openCount }} offen</span>
                <span class="rounded-full bg-gray-100 px-3 py-1 font-medium text-gray-500 dark:bg-gray-700 dark:text-gray-400">{{ $cases->count() - $openCount }} abgeschlossen</span>
            </div>
            @if(!$camp['konekta'])
                <div class="flex flex-wrap items-center gap-2">
                    @if(Auth::user()->isManager())
                        <a href="{{ route('healthinformation.print', $healthinformation) }}" class="{{ $buttonSecondary }}" target="_blank">Druckversion</a>
                    @endif
                    <details class="relative" id="protocol_menu">
                        <summary class="{{ $buttonSecondary }} cursor-pointer list-none">J+S-Notfallblatt ▾</summary>
                        <div class="absolute right-0 z-20 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-lg border-1 border-gray-200 bg-(--background-card) p-2 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                            <a href="{{ asset('files/Notfallblatt.pdf') }}" target="_blank" class="block rounded-md px-3 py-2 text-sm text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700">Leeres Notfallblatt herunterladen</a>
                            @if(Auth::user()->canAccessEmergencySheet())
                                @if($healthinformation['file_protocol'])
                                    <a href="{{ route('downloadProtocol', $healthinformation) }}" class="block rounded-md px-3 py-2 text-sm text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700">Hochgeladenes Blatt herunterladen</a>
                                @endif
                                <form action="{{ route('uploadProtocol', $healthinformation) }}" method="POST" enctype="multipart/form-data" class="mt-1 border-t border-gray-200 px-3 pt-3 pb-1 dark:border-gray-700">
                                    @csrf
                                    <label for="file_protocol" class="{{ $labelClass }}">Ausgefülltes Blatt hochladen</label>
                                    <input type="file" name="file_protocol" id="file_protocol" required class="mb-2 block w-full cursor-pointer rounded-lg border-1 border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                    <button type="submit" class="{{ $buttonSecondary }}">Hochladen</button>
                                </form>
                            @endif
                        </div>
                    </details>
                </div>
            @endif
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border-1 border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-gray-800 dark:text-red-400" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-label="Wichtig vor jeder Behandlung" id="important_information" class="mb-5 grid gap-4 rounded-lg border-1 border-l-4 border-gray-200 border-l-red-600 bg-(--background-card) p-4 sm:grid-cols-2 xl:grid-cols-4 dark:border-gray-700 dark:border-l-red-500 dark:bg-gray-800">
            <div>
                <div class="{{ $sectionLabel }}">Allergien</div>
                <div class="font-semibold {{ $healthinformation['allergy'] ? 'text-red-700 dark:text-red-400' : 'text-gray-500' }}">{!! $healthinformation['allergy'] ? nl2br(e($healthinformation['allergy'])) : 'Keine Angaben' !!}</div>
            </div>
            <div>
                <div class="{{ $sectionLabel }}">Notfallmedikation</div>
                <div class="font-semibold text-gray-900 dark:text-white">{{ $healthinformation['drug_emergency'] ?: 'Keine Angaben' }}</div>
            </div>
            <div>
                <div class="{{ $sectionLabel }}">Ohne Rückfrage erlaubt</div>
                <div class="mt-1 flex flex-wrap gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-sm font-semibold {{ $healthinformation['ointment_only_contact'] ? $lightClasses['green']['pill'] : $lightClasses['red']['pill'] }}">Salben: {{ $healthinformation['ointment_only_contact'] ? 'Ja' : 'Nein' }}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-sm font-semibold {{ $healthinformation['drugs_only_contact'] ? $lightClasses['green']['pill'] : $lightClasses['red']['pill'] }}">Medikamente: {{ $healthinformation['drugs_only_contact'] ? 'Ja' : 'Nein' }}</span>
                </div>
            </div>
            <div>
                <div class="{{ $sectionLabel }}">Dauermedikation</div>
                <div class="font-semibold text-gray-900 dark:text-white">{{ $healthinformation['drug_longterm'] ?: 'Keine Angaben' }}</div>
            </div>
        </section>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="grid gap-5">
                <section id="intervention_form_card" class="rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800" aria-labelledby="intervention_form_title">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                        <h2 id="intervention_form_title" class="text-lg font-bold text-gray-900 dark:text-white">
                            @if($isEdit)
                                Intervention {{ $intervention->number() }} {{ $intervention['to_close'] ? 'abschliessen' : 'bearbeiten' }}
                            @elseif($isFollowUp)
                                Folgeeintrag erfassen
                            @else
                                Neue Intervention erfassen
                            @endif
                        </h2>
                        @if(!$isEdit && $masterOptions->isNotEmpty())
                            <div class="inline-flex rounded-lg bg-gray-100 p-1 dark:bg-gray-700" role="group" aria-label="Art des Eintrags" id="mode_switch">
                                <button type="button" data-mode="new" aria-pressed="{{ $isFollowUp ? 'false' : 'true' }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 aria-pressed:bg-white aria-pressed:text-gray-900 aria-pressed:shadow-sm dark:text-gray-300 dark:aria-pressed:bg-gray-800 dark:aria-pressed:text-white">Neue Intervention</button>
                                <button type="button" data-mode="followup" aria-pressed="{{ $isFollowUp ? 'true' : 'false' }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-gray-600 aria-pressed:bg-white aria-pressed:text-gray-900 aria-pressed:shadow-sm dark:text-gray-300 dark:aria-pressed:bg-gray-800 dark:aria-pressed:text-white">Folgeeintrag</button>
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('interventions.store') }}" method="POST" enctype="multipart/form-data" accept-charset="UTF-8" class="p-4" id="intervention_form">
                        @csrf
                        <input type="hidden" name="health_information_id" value="{{ $intervention['health_information_id'] }}">
                        @if($isEdit)
                            <input type="hidden" name="intervention_id" value="{{ $intervention['id'] }}">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-900 dark:bg-gray-700 dark:text-blue-200">
                                <span>{{ $intervention['to_close'] ? 'Prüfe die Angaben und fülle «Weiteres Prozedere» aus.' : 'Du bearbeitest einen bestehenden Eintrag.' }}</span>
                                <a href="{{ route('healthinformation.show', $healthinformation) }}" class="{{ $buttonLink }}">Abbrechen</a>
                            </div>
                        @endif

                        @if((!$isEdit && $masterOptions->isNotEmpty()) || isset($intervention['intervention_master_id']))
                            <fieldset id="master_section" class="mb-4" @if(!$isFollowUp) hidden disabled @endif>
                                <label for="intervention_master_id" class="{{ $labelClass }}">Gehört zu Intervention <span class="text-red-600">*</span></label>
                                <select name="intervention_master_id" id="intervention_master_id" required class="{{ $inputClass }}">
                                    @foreach($masterOptions as $masterId => $masterName)
                                        <option value="{{ $masterId }}" @selected($masterId == old('intervention_master_id', $intervention['intervention_master_id']))>{{ $masterName }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Die Dringlichkeit der Intervention übernimmt den Wert des neusten Folgeeintrags.</p>
                            </fieldset>
                        @endif

                        <div class="grid gap-3 pb-4">
                            <span class="{{ $sectionLabel }}">Wann und wer</span>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="date" class="{{ $labelClass }}">Datum <span class="text-red-600">*</span></label>
                                    <input type="date" name="date" id="date" required value="{{ old('date', $intervention['date']) }}" class="{{ $inputClass }}">
                                </div>
                                <div>
                                    <label for="time" class="{{ $labelClass }}">Zeit <span class="text-red-600">*</span></label>
                                    <div class="flex gap-2">
                                        <input type="time" name="time" id="time" required value="{{ old('time', $intervention['time']) }}" class="{{ $inputClass }}">
                                        <button type="button" id="set_now" class="{{ $buttonSecondary }}">Jetzt</button>
                                    </div>
                                </div>
                                <div>
                                    <label for="user_erf" class="{{ $labelClass }}">Erfasst von <span class="text-red-600">*</span></label>
                                    <input type="text" name="user_erf" id="user_erf" required value="{{ old('user_erf', $intervention['user_erf']) }}" class="{{ $inputClass }}">
                                </div>
                            </div>
                            <fieldset>
                                <legend class="{{ $labelClass }}">Dringlichkeit <span class="text-red-600">*</span></legend>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach($health_status as $statusId => $statusName)
                                        @php($light = TrafficLight::tryFrom((int) $statusId)?->cssClass() ?? 'green')
                                        <label class="block">
                                            <input type="radio" name="health_status_id" value="{{ $statusId }}" class="peer sr-only" required @checked($selectedLight === (int) $statusId)>
                                            <span class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-gray-200 bg-(--background-card) px-2 py-2.5 text-sm font-semibold text-gray-900 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white {{ $lightClasses[$light]['ring'] }}">
                                                <span class="h-3.5 w-3.5 rounded-full {{ $lightClasses[$light]['dot'] }}"></span>{{ $statusName }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        </div>

                        <div class="grid gap-3 border-t border-gray-200 py-4 dark:border-gray-700">
                            <span class="{{ $sectionLabel }}">Befund</span>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label for="parameter" class="{{ $labelClass }}">Parameter / Symptom <span class="text-red-600">*</span></label>
                                    <textarea name="parameter" id="parameter" rows="2" required placeholder="z. B. Kopfweh, Temperatur, Schürfung Knie" class="{{ $inputClass }}">{{ old('parameter', $intervention['parameter']) }}</textarea>
                                </div>
                                <div>
                                    <label for="value" class="{{ $labelClass }}">Wert</label>
                                    <textarea name="value" id="value" rows="2" placeholder="z. B. 38.4 °C, Puls 92" class="{{ $inputClass }}">{{ old('value', $intervention['value']) }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-3 border-t border-gray-200 py-4 dark:border-gray-700">
                            <span class="{{ $sectionLabel }}">Massnahme</span>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label for="medication" class="{{ $labelClass }}">Intervention / Medikation</label>
                                    <textarea name="medication" id="medication" rows="3" class="{{ $inputClass }}">{{ old('medication', $intervention['medication']) }}</textarea>
                                </div>
                                <div>
                                    <label for="comment" class="{{ $labelClass }}">Bemerkung</label>
                                    <textarea name="comment" id="comment" rows="3" class="{{ $inputClass }}">{{ old('comment', $intervention['comment']) }}</textarea>
                                </div>
                            </div>
                            <label for="file" class="flex cursor-pointer flex-wrap items-center gap-4 rounded-lg border-2 border-dashed border-gray-300 p-3 hover:border-blue-500 dark:border-gray-600">
                                <span class="grid h-16 w-16 flex-none place-items-center overflow-hidden rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-gray-700 dark:text-gray-400" id="file_preview">
                                    @if($intervention['file'])
                                        <img src="{{ $intervention->imageUrl() }}" alt="Bisheriges Bild" class="h-full w-full object-cover">
                                    @else
                                        Bild
                                    @endif
                                </span>
                                <span class="text-sm">
                                    <span class="block font-semibold text-gray-900 dark:text-white">{{ $intervention['file'] ? 'Bild ersetzen' : 'Bild aufnehmen oder auswählen' }}</span>
                                    <span class="text-gray-500 dark:text-gray-400" id="file_name">Auf dem Handy öffnet sich die Kamera</span>
                                </span>
                                <input type="file" name="file" id="file" accept="image/*" capture="environment" class="sr-only">
                            </label>
                        </div>

                        <fieldset id="close_section" class="mb-4 grid gap-3 rounded-lg bg-gray-100 p-4 dark:bg-gray-700" @if(!$intervention_close) hidden disabled @endif>
                            <legend class="sr-only">Abschluss der Behandlung</legend>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="{{ $sectionLabel }}" aria-hidden="true">Abschluss der Behandlung</span>
                                @if(!$intervention_close)
                                    <button type="button" id="close_cancel" class="{{ $buttonLink }}">Nicht abschliessen</button>
                                @endif
                            </div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="date_close" class="{{ $labelClass }}">Datum Ende <span class="text-red-600">*</span></label>
                                    <input type="date" name="date_close" id="date_close" required value="{{ old('date_close', $intervention['date_close']) }}" class="{{ $inputClass }}">
                                </div>
                                <div>
                                    <label for="time_close" class="{{ $labelClass }}">Zeit Ende <span class="text-red-600">*</span></label>
                                    <input type="time" name="time_close" id="time_close" required value="{{ old('time_close', $intervention['time_close'] ? substr($intervention['time_close'], 0, 5) : null) }}" class="{{ $inputClass }}">
                                </div>
                                <div>
                                    <label for="user_close" class="{{ $labelClass }}">Erfasst von <span class="text-red-600">*</span></label>
                                    <input type="text" name="user_close" id="user_close" required value="{{ old('user_close', $intervention['user_close']) }}" class="{{ $inputClass }}">
                                </div>
                            </div>
                            <div class="grid gap-3 md:grid-cols-2">
                                <div>
                                    <label for="further_treatment" class="{{ $labelClass }}">Weiteres Prozedere <span class="text-red-600">*</span></label>
                                    <textarea name="further_treatment" id="further_treatment" rows="2" required placeholder="z. B. Eltern informiert, Kontrolle morgen" class="{{ $inputClass }}">{{ old('further_treatment', $intervention['further_treatment']) }}</textarea>
                                </div>
                                <div>
                                    <label for="comment_close" class="{{ $labelClass }}">Bemerkung zum Abschluss</label>
                                    <textarea name="comment_close" id="comment_close" rows="2" class="{{ $inputClass }}">{{ old('comment_close', $intervention['comment_close']) }}</textarea>
                                </div>
                            </div>
                        </fieldset>

                        <div class="flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                            <button type="submit" id="submit_btn" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800"
                                    data-label-save="{{ $isEdit ? 'Änderungen speichern' : 'Speichern' }}" data-label-close="Speichern und abschliessen">
                                {{ $intervention_close && !$isClosed ? 'Speichern und abschliessen' : ($isEdit ? 'Änderungen speichern' : 'Speichern') }}
                            </button>
                            @if(!$intervention_close)
                                <button type="button" id="close_open" class="{{ $buttonSecondary }}">Speichern und abschliessen …</button>
                            @endif
                            @if($isEdit && !isset($intervention['intervention_master_id']) && !$isClosed)
                                <a href="{{ route('interventions.createNew', [$healthinformation, $intervention]) }}" class="{{ $buttonSecondary }}">+ Folgeeintrag</a>
                            @endif
                            <span class="ml-auto text-xs text-gray-500 dark:text-gray-400"><span class="text-red-600">*</span> Pflichtfeld</span>
                        </div>
                    </form>
                </section>

                <section class="rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800" aria-labelledby="history_title">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                        <h2 id="history_title" class="text-lg font-bold text-gray-900 dark:text-white">Bisherige Interventionen</h2>
                        @if($cases->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter" id="history_filter" data-default="{{ $openCount > 0 ? 'open' : 'all' }}">
                                @foreach(['all' => 'Alle', 'open' => 'Offen', 'closed' => 'Abgeschlossen'] as $filterKey => $filterLabel)
                                    <button type="button" data-filter="{{ $filterKey }}" aria-pressed="{{ $filterKey === 'all' ? 'true' : 'false' }}" class="rounded-full border-1 border-gray-300 px-3 py-1 text-xs font-semibold text-gray-600 aria-pressed:border-gray-900 aria-pressed:bg-gray-900 aria-pressed:text-white dark:border-gray-600 dark:text-gray-300 dark:aria-pressed:border-white dark:aria-pressed:bg-white dark:aria-pressed:text-gray-900">{{ $filterLabel }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="grid gap-3 p-4" id="history_list">
                        @forelse($cases as $case)
                            @php($caseLight = $case['health_status_id']?->cssClass() ?? 'green')
                            <article class="intervention-case overflow-hidden rounded-lg border-1 {{ $isEdit && in_array($intervention['id'], [$case['id'], ...$case->interventions->pluck('id')]) ? 'border-blue-500 ring-2 ring-blue-200 dark:ring-blue-900' : 'border-gray-200 dark:border-gray-700' }}" data-closed="{{ $case['date_close'] ? '1' : '0' }}">
                                <div class="flex items-start gap-3 p-4">
                                    <span class="grid h-9 min-w-9 place-items-center rounded-lg bg-gray-100 px-2 font-bold text-gray-900 tabular-nums dark:bg-gray-700 dark:text-white">{{ $case->number() }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-gray-900 dark:text-white">{{ $case['parameter'] }}</div>
                                        <div class="text-sm text-gray-500 tabular-nums dark:text-gray-400">{{ Carbon::parse($case['date'])->format('d.m.Y') }} · {{ substr($case['time'], 0, 5) }} · {{ $case['user_erf'] }}</div>
                                    </div>
                                    @if($case['date_close'])
                                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">✓ Abgeschlossen</span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lightClasses[$caseLight]['pill'] }}"><span class="h-2 w-2 rounded-full {{ $lightClasses[$caseLight]['dot'] }}"></span>{{ $case['health_status_id']?->label() }}</span>
                                    @endif
                                </div>
                                @if($case['value'] || $case['medication'] || $case['comment'] || $case['file'])
                                    <dl class="grid gap-x-4 gap-y-1 px-4 pb-3 text-sm sm:ml-12 sm:grid-cols-[max-content_1fr]">
                                        @if($case['value'])<dt class="text-gray-500 dark:text-gray-400">Wert</dt><dd class="mb-1 sm:mb-0">{{ $case['value'] }}</dd>@endif
                                        @if($case['medication'])<dt class="text-gray-500 dark:text-gray-400">Massnahme</dt><dd class="mb-1 sm:mb-0">{{ $case['medication'] }}</dd>@endif
                                        @if($case['comment'])<dt class="text-gray-500 dark:text-gray-400">Bemerkung</dt><dd class="mb-1 sm:mb-0">{{ $case['comment'] }}</dd>@endif
                                        @if($case['file'])
                                            <dt class="text-gray-500 dark:text-gray-400">Bild</dt>
                                            <dd><button type="button" class="intervention-image block"><img src="{{ $case->imageUrl() }}" alt="Bild zu Intervention {{ $case->number() }}" class="h-20 w-32 rounded-lg border-1 border-gray-200 object-cover dark:border-gray-700"></button></dd>
                                        @endif
                                    </dl>
                                @endif
                                @if($case->interventions->isNotEmpty())
                                    <ol class="mx-4 mb-3 grid gap-3 border-l-2 border-gray-200 pl-5 sm:ml-16 dark:border-gray-700">
                                        @foreach($case->interventions as $followUp)
                                            @php($followUpLight = $followUp['health_status_id']?->cssClass() ?? 'green')
                                            <li class="relative">
                                                <span class="absolute -left-[1.85rem] top-1 h-3 w-3 rounded-full border-2 border-white {{ $lightClasses[$followUpLight]['dot'] }} dark:border-gray-800"></span>
                                                <div class="flex flex-wrap items-baseline gap-x-2 text-sm">
                                                    <b class="tabular-nums">{{ $followUp->number() }}</b>
                                                    <span class="text-gray-500 tabular-nums dark:text-gray-400">{{ Carbon::parse($followUp['date'])->format('d.m.Y') }} · {{ substr($followUp['time'], 0, 5) }} · {{ $followUp['user_erf'] }}</span>
                                                    <a href="{{ route('interventions.edit', $followUp) }}" class="{{ $buttonLink }}">Bearbeiten</a>
                                                </div>
                                                <p class="text-sm"><b>{{ $followUp['parameter'] }}</b>@if($followUp['value']): {{ $followUp['value'] }}@endif</p>
                                                @if($followUp['medication'])<p class="text-sm text-gray-600 dark:text-gray-400">{{ $followUp['medication'] }}</p>@endif
                                                @if($followUp['comment'])<p class="text-sm text-gray-600 dark:text-gray-400">{{ $followUp['comment'] }}</p>@endif
                                                @if($followUp['file'])
                                                    <button type="button" class="intervention-image mt-1 block"><img src="{{ $followUp->imageUrl() }}" alt="Bild zu Folgeeintrag {{ $followUp->number() }}" class="h-16 w-24 rounded-lg border-1 border-gray-200 object-cover dark:border-gray-700"></button>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif
                                @if($case['date_close'])
                                    <div class="mx-4 mb-3 rounded-lg bg-gray-100 px-3 py-2 text-sm sm:ml-16 dark:bg-gray-700">
                                        <b>Abgeschlossen</b> <span class="tabular-nums">{{ Carbon::parse($case['date_close'])->format('d.m.Y') }} {{ substr($case['time_close'], 0, 5) }}</span> · {{ $case['user_close'] }}<br>
                                        {{ $case['further_treatment'] }}
                                        @if($case['comment_close'])<br>{{ $case['comment_close'] }}@endif
                                    </div>
                                @endif
                                <div class="flex flex-wrap gap-1 border-t border-gray-200 bg-gray-50 px-2 py-1.5 dark:border-gray-700 dark:bg-gray-900/40">
                                    <a href="{{ route('interventions.edit', $case) }}" class="{{ $buttonLink }}">Bearbeiten</a>
                                    @if(!$case['date_close'])
                                        <a href="{{ route('interventions.createNew', [$healthinformation, $case]) }}" class="{{ $buttonLink }}">+ Folgeeintrag</a>
                                        <a href="{{ route('interventions.close', $case) }}" class="{{ $buttonLink }}">Abschliessen</a>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">Noch keine Interventionen erfasst.</p>
                        @endforelse
                        <p class="hidden text-sm text-gray-500 dark:text-gray-400" id="history_empty">Keine Interventionen für diesen Filter.</p>
                    </div>
                </section>
            </div>

            <aside class="rounded-lg border-1 border-gray-200 bg-(--background-card) lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto dark:border-gray-700 dark:bg-gray-800" aria-labelledby="health_information_title">
                <h2 id="health_information_title" class="border-b border-gray-200 px-4 py-3 text-lg font-bold text-gray-900 dark:border-gray-700 dark:text-white">Gesundheitsinformationen</h2>
                @php($infoRows = [
                    'Allergien' => $healthinformation['allergy'],
                    'Dauermedikation: Medikament, Dosis, Zeitpunkt' => $healthinformation['drug_longterm'],
                    'Bei Bedarf: Medikament, Dosis' => $healthinformation['drug_demand'],
                    'Notfallmedikation: Medikament, Dosis, Zeitpunkt' => $healthinformation['drug_emergency'],
                    'Bemerkungen (chronische Leiden, Bettnässer usw.)' => $healthinformation['chronicle_diseases'],
                    'Kürzliche Unfälle / Krankheiten abgeschlossen?' => $healthinformation['recent_issues'],
                    'Behandelnder Arzt: Name, Telefon' => $healthinformation['recent_issues_doctor'],
                ])
                <dl class="grid gap-3 p-4 text-sm">
                    @foreach($infoRows as $infoLabel => $infoValue)
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $infoLabel }}</dt>
                            <dd class="{{ ! $infoValue ? 'italic text-gray-400' : ($loop->first ? 'font-semibold text-red-700 dark:text-red-400' : 'text-gray-900 dark:text-white') }}">{!! $infoValue ? nl2br(e($infoValue)) : 'Keine Angaben' !!}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">Ohne Rückfrage erlaubt</dt>
                        <dd class="mt-1 flex flex-wrap gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $healthinformation['ointment_only_contact'] ? $lightClasses['green']['pill'] : $lightClasses['red']['pill'] }}">Salben: {{ $healthinformation['ointment_only_contact'] ? 'Ja' : 'Nein' }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $healthinformation['drugs_only_contact'] ? $lightClasses['green']['pill'] : $lightClasses['red']['pill'] }}">Medikamente: {{ $healthinformation['drugs_only_contact'] ? 'Ja' : 'Nein' }}</span>
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>
    </div>

    <dialog id="image_dialog" class="m-auto max-w-[min(90vw,48rem)] rounded-lg p-0 backdrop:bg-black/60">
        <img src="" alt="Bild in voller Grösse" id="image_dialog_img" class="block max-h-[85vh] max-w-full">
    </dialog>
@endsection

@push('scripts')
    <script type="module">
        const form = document.getElementById('intervention_form');
        const twoDigits = (number) => String(number).padStart(2, '0');
        const today = () => {
            const now = new Date();
            return [`${now.getFullYear()}-${twoDigits(now.getMonth() + 1)}-${twoDigits(now.getDate())}`, `${twoDigits(now.getHours())}:${twoDigits(now.getMinutes())}`];
        };

        document.getElementById('set_now').addEventListener('click', () => {
            [form.date.value, form.time.value] = today();
        });

        const modeSwitch = document.getElementById('mode_switch');
        const masterSection = document.getElementById('master_section');
        const formTitle = document.getElementById('intervention_form_title');
        modeSwitch?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-mode]');
            if (!button) {
                return;
            }
            const isFollowUp = button.dataset.mode === 'followup';
            modeSwitch.querySelectorAll('[data-mode]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            masterSection.hidden = !isFollowUp;
            masterSection.disabled = !isFollowUp;
            formTitle.textContent = isFollowUp ? 'Folgeeintrag erfassen' : 'Neue Intervention erfassen';
        });

        const closeSection = document.getElementById('close_section');
        const closeOpen = document.getElementById('close_open');
        const submitButton = document.getElementById('submit_btn');
        const toggleClose = (show) => {
            closeSection.hidden = !show;
            closeSection.disabled = !show;
            closeOpen.hidden = show;
            submitButton.textContent = show ? submitButton.dataset.labelClose : submitButton.dataset.labelSave;
            if (show) {
                if (!form.date_close.value) {
                    [form.date_close.value, form.time_close.value] = today();
                }
                if (!form.user_close.value) {
                    form.user_close.value = form.user_erf.value;
                }
                form.further_treatment.focus();
            }
        };
        closeOpen?.addEventListener('click', () => toggleClose(true));
        document.getElementById('close_cancel')?.addEventListener('click', () => toggleClose(false));

        form.file.addEventListener('change', () => {
            const file = form.file.files[0];
            if (!file) {
                return;
            }
            document.getElementById('file_name').textContent = file.name;
            const preview = document.createElement('img');
            preview.src = URL.createObjectURL(file);
            preview.alt = 'Vorschau';
            preview.className = 'h-full w-full object-cover';
            document.getElementById('file_preview').replaceChildren(preview);
        });

        const filter = document.getElementById('history_filter');
        const applyFilter = (value) => {
            let visible = 0;
            document.querySelectorAll('.intervention-case').forEach((card) => {
                const show = value === 'all' || (value === 'open') === (card.dataset.closed === '0');
                card.hidden = !show;
                visible += show ? 1 : 0;
            });
            document.getElementById('history_empty').classList.toggle('hidden', visible > 0);
            filter.querySelectorAll('[data-filter]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.filter === value)));
        };
        if (filter) {
            filter.addEventListener('click', (event) => {
                const button = event.target.closest('[data-filter]');
                if (button) {
                    applyFilter(button.dataset.filter);
                }
            });
            applyFilter(filter.dataset.default);
        }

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
