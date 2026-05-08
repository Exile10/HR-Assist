@extends('layouts.app')
@section('title', 'Add experience')
@section('breadcrumbs', 'HR · ' . $company->legal_name . ' · Add experience')
@section('heading', 'Record a work experience')

@section('content')
<form method="POST" action="{{ route('hr.experiences.store') }}" class="space-y-6 max-w-3xl">
    @csrf

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
        </div>
    @endif

    <fieldset class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <legend class="px-2 font-serif text-base">Identity</legend>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3">
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">National ID</label>
                <input name="national_id" required pattern="\d{7,8}" value="{{ old('national_id') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">First name</label>
                <input name="first_name" required value="{{ old('first_name') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Last name</label>
                <input name="last_name" required value="{{ old('last_name') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
        </div>
    </fieldset>

    <fieldset class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <legend class="px-2 font-serif text-base">Employment</legend>
        <p class="text-xs text-cream-400 mt-2">
            Company auto-assigned: <strong class="text-ink-700 dark:text-cream-100">{{ $company->legal_name }}</strong>.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Job title</label>
                <input name="job_title" required value="{{ old('job_title') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Employment type</label>
                <select name="employment_type" required
                        class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">
                    @foreach (['full_time','part_time','contract','internship','temporary','consultant','volunteer'] as $t)
                        <option value="{{ $t }}" @selected(old('employment_type') === $t)>{{ str_replace('_',' ',$t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Start date</label>
                <input type="date" name="start_date" required value="{{ old('start_date') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">End date <span class="normal-case text-cream-400">(optional)</span></label>
                <input type="date" name="end_date" value="{{ old('end_date') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Responsibilities</label>
                <textarea name="responsibilities" rows="4"
                          class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">{{ old('responsibilities') }}</textarea>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Supervisor name</label>
                <input name="supervisor_name" value="{{ old('supervisor_name') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Location</label>
                <input name="location" value="{{ old('location') }}"
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
        </div>
    </fieldset>

    <p class="text-xs text-cream-400">
        Once submitted, this record is <strong>immutable</strong>. Only a termination may be appended later.
    </p>

    <div class="flex items-center justify-end gap-2">
        <a href="{{ route('hr.dashboard') }}"
           class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">Cancel</a>
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">
            Save & finalize
        </button>
    </div>
</form>
@endsection
