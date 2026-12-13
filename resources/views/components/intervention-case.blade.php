@props(['case', 'healthinformation', 'highlighted' => false, 'person' => null])
@use('Carbon\Carbon')
{{-- Karte einer Intervention mit ihren Folgeeinträgen; Patientenprotokoll und «Alle Interventionen». --}}
@php
    $lightClasses = [
        'green' => ['dot' => 'bg-green-600', 'pill' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'],
        'yellow' => ['dot' => 'bg-yellow-400', 'pill' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-200'],
        'red' => ['dot' => 'bg-red-600', 'pill' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
    ];
    $buttonLink = 'rounded-md px-2 py-1 text-sm font-medium text-blue-700 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-gray-700';
    $caseLight = $case['health_status_id']?->cssClass() ?? 'green';
    $searchText = mb_strtolower(implode(' ', array_filter([
        $person, $case->number(), $case['parameter'], $case['value'], $case['medication'], $case['comment'], $case['user_erf'],
        ...$case->interventions->flatMap(fn ($followUp) => [$followUp['parameter'], $followUp['value'], $followUp['medication']])->all(),
    ])));
@endphp
<article class="intervention-case overflow-hidden rounded-lg border-1 {{ $highlighted ? 'border-blue-500 ring-2 ring-blue-200 dark:ring-blue-900' : 'border-gray-200 dark:border-gray-700' }}"
         data-closed="{{ $case['date_close'] ? '1' : '0' }}" data-light="{{ $case['date_close'] ? 'closed' : $caseLight }}" data-search="{{ $searchText }}">
    <div class="flex items-start gap-3 p-4">
        <span class="grid h-9 min-w-9 place-items-center rounded-lg bg-gray-100 px-2 font-bold text-gray-900 tabular-nums dark:bg-gray-700 dark:text-white">{{ $case->number() }}</span>
        <div class="min-w-0 flex-1">
            @if($person)
                <a href="{{ route('healthinformation.show', $healthinformation) }}" class="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-400">{{ $person }}</a>
            @endif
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
                <dd><button type="button" class="intervention-image block"><img src="{{ $case->imageUrl() }}" alt="Bild zu Intervention {{ $case->number() }}" loading="lazy" class="h-20 w-32 rounded-lg border-1 border-gray-200 object-cover dark:border-gray-700"></button></dd>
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
                        <button type="button" class="intervention-image mt-1 block"><img src="{{ $followUp->imageUrl() }}" alt="Bild zu Folgeeintrag {{ $followUp->number() }}" loading="lazy" class="h-16 w-24 rounded-lg border-1 border-gray-200 object-cover dark:border-gray-700"></button>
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
