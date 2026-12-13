@props(['placeholder' => 'Suchen …'])
{{-- Suchfeld einer Liste (resources/js/libs/list-filter.js) --}}
<div>
    <label for="list_search" class="sr-only">Suchen</label>
    <input type="search" id="list_search" data-list-search placeholder="{{ $placeholder }}" autocomplete="off"
           class="block w-full rounded-lg border-1 border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 sm:max-w-md dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400">
</div>
