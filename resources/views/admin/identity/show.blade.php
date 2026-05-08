@extends('layouts.app')
@section('title', 'Identity claim')
@section('breadcrumbs', 'Identity claims · ' . $claim->user->email)
@section('heading', 'Review identity claim')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">User</p>
        <p class="mt-1 font-serif text-lg">{{ $claim->user->name }}</p>
        <p class="text-sm text-cream-400">{{ $claim->user->email }}</p>

        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-cream-400">Claimed National ID</dt><dd class="font-mono">{{ $claim->employee->national_id }}</dd></div>
            <div class="flex justify-between"><dt class="text-cream-400">Submitted</dt><dd>{{ optional($claim->claimed_at)->format('Y-m-d H:i') }}</dd></div>
            <div class="flex justify-between"><dt class="text-cream-400">Submission IP</dt><dd class="font-mono text-xs">{{ $claim->claim_ip ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-cream-400">Status</dt><dd>{{ $claim->claim_status }}</dd></div>
        </dl>
    </div>

    <div class="rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
        <p class="text-[11px] uppercase tracking-widest text-cream-400">ID photo</p>
        @if ($photo && $claim->claim_status === 'pending')
            <img src="{{ route('admin.identity.photo', $claim) }}"
                 alt="ID photo"
                 class="mt-3 max-h-96 rounded-lg border border-cream-200 dark:border-ink-700"/>
            <p class="mt-2 text-xs text-cream-400">
                Original filename: <code>{{ $photo->original_name }}</code><br>
                {{ number_format($photo->size_bytes / 1024) }} KB · sha256 <code class="font-mono">{{ Str::limit($photo->sha256, 14, '') }}…</code>
            </p>
        @else
            <p class="mt-3 text-sm text-cream-400">Photo has been discarded after review.</p>
        @endif
    </div>
</div>

@if ($claim->claim_status === 'pending')

{{-- =============================================== Korapay NRB cross-check --}}
<section class="mt-6 rounded-2xl border border-cream-200 bg-white p-5 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="font-serif text-lg">National Registration Bureau check</h2>
            <p class="mt-1 text-xs text-cream-400">
                Calls Korapay's identity API with the National ID and the user's name. The result is logged to the audit trail.
            </p>
        </div>
        <form method="POST" action="{{ route('admin.identity.verify-nrb', $claim) }}">
            @csrf
            <button class="rounded-lg bg-ink-800 px-4 py-2 text-sm font-medium text-white hover:bg-ink-700 dark:bg-cream-200 dark:text-ink-900 dark:hover:bg-cream-100">
                Run NRB check
            </button>
        </form>
    </div>

    @if ($latestNrb)
        @php
            $tone = match ($latestNrb->status) {
                'success'   => ['ring' => 'border-moss-500/40 bg-moss-500/10 text-moss-700 dark:text-moss-500', 'label' => '✔ Verified'],
                'mismatch'  => ['ring' => 'border-amber-300/50 bg-amber-50 text-amber-800 dark:bg-amber-900/20 dark:text-amber-200', 'label' => '⚠ Name mismatch'],
                'not_found' => ['ring' => 'border-rose-200 bg-rose-50 text-rose-700', 'label' => '✘ Not found in NRB'],
                default     => ['ring' => 'border-cream-200 bg-cream-50 text-ink-700 dark:bg-ink-700 dark:text-cream-200', 'label' => 'Could not contact NRB'],
            };
        @endphp
        <div class="mt-4 rounded-lg border px-4 py-3 text-sm {{ $tone['ring'] }}">
            <p class="font-medium">{{ $tone['label'] }}</p>
            <p class="text-xs mt-1 opacity-80">
                Last checked {{ optional($latestNrb->verified_at ?? $latestNrb->created_at)->diffForHumans() }}
                · provider {{ $latestNrb->provider }}
                @if ($latestNrb->response_ms) · {{ $latestNrb->response_ms }} ms @endif
            </p>
            @if ($latestNrb->status === 'success' && $latestNrb->response_payload)
                @php $r = $latestNrb->response_payload['data'] ?? $latestNrb->response_payload; @endphp
                <dl class="mt-3 grid grid-cols-2 gap-2 text-xs text-ink-700 dark:text-cream-200">
                    <div><dt class="text-cream-400">NRB name</dt><dd>{{ trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—' }}</dd></div>
                    <div><dt class="text-cream-400">NRB DOB</dt><dd>{{ $r['date_of_birth'] ?? '—' }}</dd></div>
                </dl>
            @endif
        </div>
    @else
        <p class="mt-4 text-sm text-cream-400">No NRB check has been run for this claim yet by you.</p>
    @endif
</section>

<form method="POST" action="{{ route('admin.identity.approve', $claim) }}" class="mt-6 inline-block">
    @csrf
    <button class="rounded-lg bg-moss-500 px-5 py-2 text-sm font-medium text-white hover:bg-moss-600">
        Approve · Verify identity
    </button>
</form>

<form method="POST" action="{{ route('admin.identity.reject', $claim) }}"
      x-data="{ open: false }" class="mt-6 inline-block">
    @csrf
    <button type="button" @click="open = !open"
            class="rounded-lg border border-rose-300 bg-rose-50 px-5 py-2 text-sm font-medium text-rose-700 hover:bg-rose-100">
        Reject…
    </button>
    <div x-show="open" x-cloak class="mt-3 max-w-md space-y-2">
        <textarea name="reason" required maxlength="500" rows="3" placeholder="Reason (will be visible to the user)"
                  class="w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-rose-500 focus:ring-rose-500 dark:bg-ink-900 dark:border-ink-700"></textarea>
        @error('reason')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
        <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">
            Confirm rejection
        </button>
    </div>
</form>
@endif
@endsection
