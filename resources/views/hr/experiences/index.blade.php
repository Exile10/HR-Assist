@extends('layouts.app')
@section('title', 'Search history')
@section('breadcrumbs', 'HR · Search')
@section('heading', 'Search employment history')

@section('content')
<form method="POST" action="{{ route('hr.search') }}" class="max-w-xl rounded-2xl border border-cream-200 bg-white shadow-soft p-5 flex gap-2 dark:bg-ink-800 dark:border-ink-700">
    @csrf
    <input name="national_id" required pattern="\d{7,8}" placeholder="National ID (7–8 digits)"
           class="flex-1 rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
    <button class="rounded-lg bg-clay-600 px-5 text-sm font-medium text-white hover:bg-clay-700">Search</button>
</form>
@endsection
