@extends('layouts.layout')

@php
    $buttonPrimary = 'inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 dark:bg-blue-600 dark:hover:bg-blue-700';
    $buttonSecondary = 'inline-flex items-center rounded-lg border-1 border-gray-300 bg-(--background-card) px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-700';
@endphp

@section('content')
    <x-page-title :title="$title" :help="$help"/>
    <div class="container-fluid pb-10">
        @if (Session::has('deleted_healthform'))
            <p class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-gray-800 dark:text-red-400">{{ session('deleted_healthform') }}</p>
        @endif
        @if (Auth::user()->isManager())
            <div class="mb-4 flex flex-wrap items-start gap-3">
                <a href="{{ route('healthforms.create') }}" class="{{ $buttonPrimary }}">Gesundheitsblatt erstellen</a>
                <a href="{{ route('healthforms.downloadFile') }}" class="{{ $buttonSecondary }}">Gesundheitsblätter herunterladen</a>
                <details class="relative">
                    <summary class="{{ $buttonSecondary }} cursor-pointer list-none">Teilnehmerliste hochladen ▾</summary>
                    <div class="absolute z-20 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-lg border-1 border-gray-200 bg-(--background-card) p-4 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                        <a href="{{ asset('files/vorlage.xlsx') }}" class="text-sm font-medium text-blue-700 hover:underline dark:text-blue-400">Vorlage herunterladen</a>
                        <form action="{{ route('dashboard.healthforms.uploadFile') }}" method="POST" enctype="multipart/form-data" class="mt-3 grid gap-2">
                            @csrf
                            <label for="file" class="text-sm font-medium text-gray-900 dark:text-white">Ausgefüllte Vorlage</label>
                            <input type="file" name="file" id="file" required class="block w-full cursor-pointer rounded-lg border-1 border-gray-300 bg-gray-50 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            <button type="submit" class="{{ $buttonPrimary }} justify-self-start">Hochladen</button>
                        </form>
                    </div>
                </details>
            </div>
        @endif
        <x-health-form-list :health-forms="$healthForms" :camp="Auth::user()->camp"/>
    </div>
@endsection
