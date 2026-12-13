@props(['key', 'type' => 'text', 'first' => 'asc'])
{{-- Spaltenkopf, der die Liste sortiert (resources/js/libs/list-filter.js); Einträge brauchen data-sort-{key} --}}
<button type="button" data-list-sort="{{ $key }}" data-sort-type="{{ $type }}" data-sort-first="{{ $first }}" title="Sortieren"
        {{ $attributes->merge(['class' => 'group inline-flex items-center gap-1 justify-self-start rounded uppercase tracking-wide outline-none hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-blue-500 data-[direction=asc]:text-gray-900 data-[direction=desc]:text-gray-900 dark:hover:text-white dark:data-[direction=asc]:text-white dark:data-[direction=desc]:text-white']) }}>
    {{ $slot }}
    <svg class="h-3 w-3 opacity-40 group-data-[direction=asc]:opacity-100 group-data-[direction=desc]:rotate-180 group-data-[direction=desc]:opacity-100" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 15 6-6 6 6"/></svg>
</button>
