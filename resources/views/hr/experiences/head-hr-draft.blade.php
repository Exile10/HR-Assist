@extends('layouts.app')
@section('title', 'Finalize my Head HR record')
@section('breadcrumbs', 'HR · ' . $company->legal_name . ' · My Head HR record')
@section('heading', 'Finalize your Head HR record')

@section('content')
<div class="max-w-2xl">

@if (! $draft)
    <div class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-sm">
            There is no auto-created Head HR draft waiting for you at <strong>{{ $company->legal_name }}</strong>.
            This page becomes available the moment you are appointed Head HR — the system creates a draft
            employment record on your behalf so you don't have to record your own employment (which the
            self-block rule would otherwise prevent).
        </p>
    </div>

@else

<div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 mb-5 dark:bg-amber-900/20 dark:border-amber-900/40 dark:text-amber-200">
    <p class="font-medium">A draft Head HR record was created for you on {{ optional($draft->start_date)->format('Y-m-d') }}.</p>
    <p class="mt-1">
        Add your responsibilities, supervisor, and location below to finalize it. Once finalized,
        the record becomes immutable like any other work experience — only your successor will be
        able to append a termination, and only when they are appointed.
    </p>
</div>

<form method="POST" action="{{ route('hr.head-hr-draft.finalize') }}"
      class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft space-y-4 dark:bg-ink-800 dark:border-ink-700">
    @csrf

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div>
        <label class="block text-[11px] uppercase tracking-widest text-cream-400">Responsibilities</label>
        <textarea name="responsibilities" required rows="4" maxlength="5000" placeholder="What you do day-to-day in this role"
                  class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">{{ old('responsibilities') }}</textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Supervisor name <span class="normal-case text-cream-400">(optional)</span></label>
            <input name="supervisor_name" value="{{ old('supervisor_name') }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Location</label>
            <input name="location" value="{{ old('location', $company->city) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Skills <span class="normal-case text-cream-400">(comma-separated)</span></label>
            <input name="skills" value="{{ old('skills') }}" placeholder="leadership, hr policy, compliance"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2 pt-2">
        <a href="{{ route('hr.dashboard') }}"
           class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">Later</a>
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">
            Save & finalize my record
        </button>
    </div>
</form>
@endif

</div>
@endsection
