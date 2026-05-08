@extends('layouts.app')
@section('title', 'Raise dispute')
@section('breadcrumbs', 'Employee · Raise dispute')
@section('heading', 'Raise a dispute')

@section('content')
<div class="max-w-2xl space-y-5">
    <div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">Disputing record</p>
        <p class="mt-1 font-serif text-lg">{{ $experience->job_title }}</p>
        <p class="text-sm text-cream-400">{{ $experience->company->legal_name ?? '—' }}
            <span class="text-cream-300">·</span>
            {{ optional($experience->start_date)->format('Y-m-d') }} → {{ optional($experience->end_date)->format('Y-m-d') ?? 'present' }}</p>
    </div>

    <form method="POST" action="{{ route('me.disputes.store', $experience) }}"
          class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft space-y-4 dark:bg-ink-800 dark:border-ink-700">
        @csrf

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Subject</label>
            <input name="subject" required maxlength="191" value="{{ old('subject') }}" placeholder="e.g. End date is wrong"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Describe what's wrong</label>
            <textarea name="description" required rows="6" maxlength="5000"
                      class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700">{{ old('description') }}</textarea>
            <p class="mt-1 text-xs text-cream-400">Provide as much detail as you can. The company's Head HR will be notified.</p>
        </div>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('me.dashboard') }}"
               class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">Cancel</a>
            <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Submit dispute</button>
        </div>
    </form>
</div>
@endsection
