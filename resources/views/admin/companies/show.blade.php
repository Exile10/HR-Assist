@extends('layouts.app')
@section('title', $company->legal_name)
@section('breadcrumbs', 'Companies · ' . $company->legal_name)
@section('heading', $company->legal_name)

@section('actions')
    <a href="{{ route('admin.companies.edit', $company) }}"
       class="rounded-lg border border-cream-200 bg-white px-3.5 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
        Edit
    </a>
    @if ($company->status === 'active')
        <form method="POST" action="{{ route('admin.companies.suspend', $company) }}" class="inline">
            @csrf
            <button onclick="return confirm('Suspend this company? Its HR staff cannot record new experiences while suspended.')"
                    class="rounded-lg bg-rose-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-rose-700">
                Suspend
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.companies.activate', $company) }}" class="inline">
            @csrf
            <button class="rounded-lg bg-moss-500 px-3.5 py-2 text-sm font-medium text-white hover:bg-moss-600">
                Activate
            </button>
        </form>
    @endif
@endsection

@section('content')

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
    <x-stat-card label="Status"        :value="ucfirst($company->status)"
                 :tone="$company->status === 'active' ? 'moss' : 'amber'"/>
    <x-stat-card label="Experiences"   :value="number_format($stats['experiences'])"/>
    <x-stat-card label="Fraud (open)"  :value="number_format($stats['fraud_open'])" tone="rose"/>
</div>

<dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
    @foreach ([
        'Legal name'      => $company->legal_name,
        'Trading name'    => $company->trading_name,
        'Registration #'  => $company->registration_number,
        'Tax ID'          => $company->tax_id,
        'Industry'        => $company->industry,
        'Country / city'  => trim($company->country.' · '.$company->city, ' ·'),
        'Contact email'   => $company->contact_email,
        'Contact phone'   => $company->contact_phone,
        'Verified at'     => optional($company->verified_at)->format('Y-m-d') ?? '—',
    ] as $label => $value)
        <div class="rounded-2xl border border-cream-200 bg-white p-4 shadow-soft dark:bg-ink-800 dark:border-ink-700">
            <dt class="text-[11px] uppercase tracking-widest text-cream-400">{{ $label }}</dt>
            <dd class="text-sm mt-1 truncate">{{ $value ?: '—' }}</dd>
        </div>
    @endforeach
</dl>

{{-- =============================================== Head HR --}}
<section class="rounded-2xl border border-cream-200 bg-white shadow-soft mb-6 dark:bg-ink-800 dark:border-ink-700">
    <div class="px-5 py-4 border-b border-cream-200 dark:border-ink-700 flex items-center justify-between">
        <h2 class="font-serif text-lg">Head HR</h2>
        <button x-data x-on:click="$refs.appointHead.classList.toggle('hidden')"
                class="text-xs text-clay-700 hover:underline dark:text-clay-300">+ Appoint Head HR</button>
    </div>

    <ul class="divide-y divide-cream-200 dark:divide-ink-700">
        @forelse ($company->headHrProfiles as $hh)
            <li class="px-5 py-4 flex items-center justify-between gap-4">
                <div>
                    <p class="font-medium">{{ $hh->user?->name ?? '—' }}</p>
                    <p class="text-xs text-cream-400">{{ $hh->user?->email }}</p>
                    <p class="text-xs text-cream-400 mt-0.5">Appointed {{ optional($hh->appointed_at)->format('Y-m-d') }}</p>
                </div>
                <form method="POST" action="{{ route('admin.companies.head-hr.revoke', [$company, $hh]) }}">
                    @csrf @method('DELETE')
                    <button onclick="return confirm('Revoke this Head HR?')"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                        Revoke
                    </button>
                </form>
            </li>
        @empty
            <li class="px-5 py-8 text-center text-sm text-cream-400">No active Head HR.</li>
        @endforelse
    </ul>

    <form x-ref="appointHead" method="POST" action="{{ route('admin.companies.head-hr.appoint', $company) }}"
          x-data="{ mode: 'new' }"
          class="hidden border-t border-cream-200 px-5 py-5 space-y-3 dark:border-ink-700">
        @csrf
        <div class="flex gap-3 text-sm">
            <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="new" x-model="mode"> Create new user</label>
            <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="existing" x-model="mode"> Use existing user ID</label>
        </div>
        <div x-show="mode === 'new'" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input name="first_name" placeholder="First name"
                   class="rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            <input name="last_name" placeholder="Last name"
                   class="rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            <input name="email" type="email" placeholder="Email"
                   class="rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div x-show="mode === 'existing'">
            <input name="user_id" type="number" placeholder="User ID"
                   class="rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Appoint</button>
    </form>
</section>

{{-- =============================================== Standard HR --}}
<section class="rounded-2xl border border-cream-200 bg-white shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <div class="px-5 py-4 border-b border-cream-200 dark:border-ink-700 flex items-center justify-between">
        <h2 class="font-serif text-lg">Standard HR ({{ $company->hrProfiles->count() }})</h2>
    </div>

    <div class="px-5 pt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:bg-amber-900/20 dark:border-amber-900/40 dark:text-amber-200">
            <p class="font-medium">Suspend</p>
            <p class="mt-1 opacity-90">Pause the user's access at this company. They keep the account; they just can't add or terminate experiences here until reinstated. Reversible.</p>
        </div>
        <div class="rounded-lg border border-clay-100 bg-clay-50 p-3 text-clay-700 dark:bg-clay-700/15 dark:border-clay-700/40 dark:text-clay-200">
            <p class="font-medium">Promote</p>
            <p class="mt-1 opacity-90">Raise this Standard HR to <strong>Head HR</strong> for this company. The current Head HR (if any) is automatically revoked — only one Head HR per company.</p>
        </div>
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-rose-700 dark:bg-rose-900/20 dark:border-rose-900/40 dark:text-rose-200">
            <p class="font-medium">Revoke</p>
            <p class="mt-1 opacity-90">End the HR membership at this company permanently. They can be re-appointed later. The user account itself is untouched — they may still be HR at other companies.</p>
        </div>
    </div>
    <ul class="divide-y divide-cream-200 dark:divide-ink-700">
        @forelse ($company->hrProfiles as $hr)
            <li class="px-5 py-3 flex items-center justify-between gap-4 text-sm">
                <div>
                    <p class="font-medium">{{ $hr->user?->name ?? '—' }}</p>
                    <p class="text-xs text-cream-400">{{ $hr->user?->email }} · {{ $hr->department?->name ?? '—' }} · {{ $hr->job_title }}</p>
                </div>
                <div class="flex gap-2 items-center">
                    <span @class([
                        'rounded-full px-2 py-0.5 text-[11px] font-medium',
                        'bg-moss-500/15 text-moss-700 dark:text-moss-500' => $hr->status === 'active',
                        'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $hr->status === 'suspended',
                        'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $hr->status === 'revoked',
                    ])>{{ $hr->status }}</span>
                    @if ($hr->status === 'active')
                        <form method="POST" action="{{ route('admin.companies.hr.suspend', [$company, $hr]) }}" class="inline">
                            @csrf
                            <button class="text-xs text-rose-600 hover:underline">Suspend</button>
                        </form>
                        <form method="POST" action="{{ route('admin.companies.hr.promote', [$company, $hr]) }}" class="inline">
                            @csrf
                            <button onclick="return confirm('Promote this HR to Head HR? The current Head HR will be revoked.')"
                                    class="text-xs text-clay-700 hover:underline dark:text-clay-300">Promote</button>
                        </form>
                    @elseif ($hr->status === 'suspended')
                        <form method="POST" action="{{ route('admin.companies.hr.reinstate', [$company, $hr]) }}" class="inline">
                            @csrf
                            <button class="text-xs text-moss-700 hover:underline">Reinstate</button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li class="px-5 py-8 text-center text-sm text-cream-400">No HR staff yet.</li>
        @endforelse
    </ul>
</section>
@endsection
