@extends('layouts.layout')

@php
    $card = 'rounded-lg border-1 border-gray-200 bg-(--background-card) dark:border-gray-700 dark:bg-gray-800';
    $columns = 'md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_2.5rem]';
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help"/>
    <div class="container-fluid pb-10">
        @if (Session::has('deleted_user'))
            <p class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-gray-800 dark:text-red-400">{{ session('deleted_user') }}</p>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border-1 border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-gray-800 dark:text-red-400" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-1">
                <section class="{{ $card }} p-4" aria-labelledby="add_user_title">
                    <h2 id="add_user_title" class="mb-3 text-lg font-bold text-gray-900 dark:text-white">Bestehende Person hinzufügen</h2>
                    <x-forms.form :action="route('users.add')" accept-charset="UTF-8" method="POST" fullWidth=true>
                        <x-forms.container>
                            <x-forms.text label="E-Mail der Person:" name="username_add" required=true class="autocomplete_txt" placeholder="name@abt.ch"/>
                        </x-forms.container>
                        <x-forms.container>
                            <x-forms.select label="Rolle:" name="role_id_add" required=true :collection="$roles"/>
                        </x-forms.container>
                        <x-forms.hidden name="user_id" class="autocomplete_txt"/>
                        <x-forms.container>
                            <x-forms.button type="submit" class="btn btn-primary">Person hinzufügen</x-forms.button>
                        </x-forms.container>
                    </x-forms.form>
                </section>
                <section class="{{ $card }} p-4" aria-labelledby="create_user_title">
                    <h2 id="create_user_title" class="mb-3 text-lg font-bold text-gray-900 dark:text-white">Neue Person erstellen</h2>
                    <x-forms.form :action="route('dashboard.users.store')" accept-charset="UTF-8" method="POST" fullWidth=true>
                        <x-forms.container>
                            <x-forms.text label="Name:" name="username" required=true placeholder="name@abt.ch" autocomplete="username"/>
                        </x-forms.container>
                        <x-forms.container>
                            <x-forms.text label="E-Mail:" name="email" type="email" required=true placeholder="name@abt.ch" autocomplete="email"/>
                        </x-forms.container>
                        <x-forms.container>
                            <x-forms.select label="Rolle:" name="role_id" required=true :collection="$roles"/>
                        </x-forms.container>
                        <x-forms.container>
                            <x-forms.text label="Passwort:" name="password" required=true type="password" autocomplete="new-password"/>
                        </x-forms.container>
                        <x-forms.container>
                            <x-forms.text label="Passwort bestätigen:" name="password_confirmation" required=true type="password" autocomplete="new-password"/>
                        </x-forms.container>
                        <x-forms.container>
                            <x-forms.button type="submit" class="btn btn-primary">Person erstellen</x-forms.button>
                        </x-forms.container>
                    </x-forms.form>
                </section>
            </div>

            <section class="{{ $card }} max-xl:order-first" aria-labelledby="user_list_title" data-list>
                <div class="grid gap-3 border-b border-gray-200 p-4 dark:border-gray-700">
                    <h2 id="user_list_title" class="text-lg font-bold text-gray-900 dark:text-white">Personen im Lager</h2>
                    <x-list.chips group="active" label="Status" :options="['all' => 'Alle', 'active' => 'Aktiv', 'inactive' => 'Inaktiv']"/>
                    <x-list.search placeholder="Suchen: Name oder Rolle …"/>
                </div>
                <div class="hidden {{ $columns }} gap-4 border-b border-gray-200 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 md:grid dark:border-gray-700 dark:text-gray-400">
                    <span>Name</span><span>Rolle</span><span>Letztes Login</span><span>Status</span><span class="sr-only">Aktionen</span>
                </div>
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($campUsers as $campUser)
                        @php($roleName = $roleNames[$campUser->role_id?->value] ?? '')
                        <li class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1 px-4 py-3 {{ $columns }} md:items-center"
                            data-list-item data-active="{{ $campUser->active ? 'active' : 'inactive' }}" data-search="{{ mb_strtolower($campUser->user->username.' '.$roleName) }}">
                            <a href="{{ route('dashboard.users.edit', $campUser->user) }}" class="min-w-0 truncate font-semibold text-blue-700 hover:underline dark:text-blue-400" title="Person bearbeiten">{{ $campUser->user->username }}</a>
                            <span class="col-start-1 text-sm text-gray-600 md:col-start-auto dark:text-gray-300">{{ $roleName }}</span>
                            <span class="col-start-1 text-sm text-gray-500 md:col-start-auto dark:text-gray-400">{{ $campUser->user->last_login_at ? 'Login '.$campUser->user->last_login_at->diffForHumans() : 'Noch nie angemeldet' }}</span>
                            <span class="col-start-1 md:col-start-auto">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $campUser->active ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ $campUser->active ? 'Aktiv' : 'Inaktiv' }}</span>
                            </span>
                            <form action="{{ route('dashboard.users.destroy', $campUser->user) }}" method="POST" class="col-start-2 row-span-4 row-start-1 self-center md:col-start-auto md:row-span-1 md:row-start-auto"
                                  data-confirm="{{ $campUser->user->username }} aus dem Lager entfernen?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" data-danger data-confirm-label="Entfernen" title="Aus dem Lager entfernen"
                                        class="rounded-md p-2 text-red-700 hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-700">
                                    <svg class="h-5 w-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg>
                                    <span class="sr-only">Aus dem Lager entfernen</span>
                                </button>
                            </form>
                        </li>
                    @empty
                        <li class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">Noch keine Personen in diesem Lager.</li>
                    @endforelse
                </ul>
                <x-list.empty/>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="module">
        $(document).on('focus', "[name='username_add']", function () {
            $(this).autocomplete({
                minLength: 3,
                highlight: true,
                source: function (request, response) {
                    $.ajax({
                        url: "{{ route('searchajaxuser') }}",
                        dataType: 'json',
                        data: { term: request.term, type: 'username' },
                        success: function (data) {
                            response($.map(data, (item) => ({ label: item['username'] + ' - ' + item['email'], value: item['username'], data: item })));
                        },
                    });
                },
                select: function (event, ui) {
                    $("[name='username_add']").val(ui.item.data.username);
                    $("[name='user_id']").val(ui.item.data.id);

                    return false;
                },
            });
        });
    </script>
@endpush
