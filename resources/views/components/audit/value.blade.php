@props(['field', 'value'])
{{-- Ein Wert aus old_values/new_values eines Audits: Ampel als Badge, leere Werte als Strich, sonst roh --}}
@php
    $light = $field === 'health_status_id' && is_numeric($value) ? \App\Enums\TrafficLight::tryFrom((int) $value) : null;
    $lightClasses = [
        'green' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'yellow' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-200',
        'red' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
    ];
@endphp
@if($light)
    <span {{ $attributes->merge(['class' => 'rounded-full px-2 py-0.5 text-xs font-semibold '.$lightClasses[$light->cssClass()]]) }}>{{ $light->label() }}</span>
@elseif($value === null || $value === '')
    <span {{ $attributes->merge(['class' => 'text-gray-400']) }}>–</span>
@elseif(is_bool($value))
    <span {{ $attributes }}>{{ $value ? 'Ja' : 'Nein' }}</span>
@else
    <span {{ $attributes->merge(['class' => 'break-words']) }}>{{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value }}</span>
@endif
