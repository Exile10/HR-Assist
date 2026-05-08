@extends('layouts.app')
@section('title', 'Add HR staff')
@section('breadcrumbs', 'HR · ' . $company->legal_name . ' · Add')
@section('heading', 'Add HR staff')

@section('content')
<form method="POST" action="{{ route('hr.staff.store') }}"
      class="max-w-2xl rounded-2xl border border-cream-200 bg-white shadow-soft p-6 space-y-5 dark:bg-ink-800 dark:border-ink-700">
    @csrf

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <p class="text-xs text-cream-400">
        The new HR will be linked to <strong class="text-ink-700 dark:text-cream-100">{{ $company->legal_name }}</strong>.
        They'll receive an email to set their password.
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
        <div class="sm:col-span-2">
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Email</label>
            <input name="email" type="email" required value="{{ old('email') }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">National ID</label>
            <input name="national_id" pattern="\d{7,8}" value="{{ old('national_id') }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Phone</label>
            <input name="phone" value="{{ old('phone') }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Job title</label>
            <input name="job_title" value="{{ old('job_title', 'HR Officer') }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Department</label>
            <select name="department_id"
                    class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">
                <option value="">—</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2">
        <a href="{{ route('hr.staff.index') }}"
           class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">Cancel</a>
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Add HR</button>
    </div>
</form>
@endsection
