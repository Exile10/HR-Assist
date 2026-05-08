@extends('layouts.app')
@section('title', 'Active employees')
@section('breadcrumbs', 'HR · ' . $company->legal_name . ' · Active employees')
@section('heading', 'Active employees at ' . $company->legal_name)

@section('content')
<div class="rounded-2xl border border-cream-200 bg-white shadow-soft overflow-hidden dark:bg-ink-800 dark:border-ink-700">
    <table class="min-w-full text-sm">
        <thead class="bg-cream-100/60 text-left text-[11px] uppercase tracking-widest text-cream-400 dark:bg-ink-800/50">
            <tr>
                <th class="px-5 py-3">Name</th>
                <th class="px-5 py-3">National ID</th>
                <th class="px-5 py-3">Job title</th>
                <th class="px-5 py-3">Start date</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-cream-200 dark:divide-ink-700">
            @forelse ($rows as $e)
                <tr class="hover:bg-cream-50/60 dark:hover:bg-ink-700/40">
                    <td class="px-5 py-3 font-medium">{{ $e->full_name_snapshot }}</td>
                    <td class="px-5 py-3 font-mono text-cream-400">{{ $e->national_id }}</td>
                    <td class="px-5 py-3">{{ $e->job_title }}</td>
                    <td class="px-5 py-3 text-cream-400">{{ optional($e->start_date)->format('Y-m-d') }}</td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('hr.experiences.terminate-form', $e) }}"
                           class="text-rose-600 hover:underline">Terminate →</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-cream-400">No active employment records at this company.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $rows->links() }}</div>
@endsection
