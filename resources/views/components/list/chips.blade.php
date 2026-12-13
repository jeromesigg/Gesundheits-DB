@props(['group', 'options', 'default' => 'all', 'label'])
{{-- Filter-Chips einer Liste (resources/js/libs/list-filter.js); $options: Wert => Beschriftung --}}
<div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ $label }}" data-list-chips="{{ $group }}" data-default="{{ $default }}" id="list_chips_{{ $group }}">
    @foreach($options as $value => $text)
        <button type="button" data-value="{{ $value }}" aria-pressed="{{ $value === $default ? 'true' : 'false' }}"
                class="rounded-full border-1 border-gray-300 px-3 py-1 text-xs font-semibold text-gray-600 aria-pressed:border-gray-900 aria-pressed:bg-gray-900 aria-pressed:text-white dark:border-gray-600 dark:text-gray-300 dark:aria-pressed:border-white dark:aria-pressed:bg-white dark:aria-pressed:text-gray-900">{{ $text }}</button>
    @endforeach
</div>
