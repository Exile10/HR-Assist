@extends('layouts.app')
@section('title', 'Profile & security')
@section('breadcrumbs', 'Account · Profile')
@section('heading', 'Profile & security')

@php
    $nid     = $user->national_id_status;        // unset / pending / verified / rejected
    $locked  = $user->isNidLocked();
@endphp

@section('content')
<div class="space-y-6 max-w-3xl">

{{-- ============================================================ Identity verification --}}
<section class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="font-serif text-lg">Identity verification</h2>
            <p class="text-xs text-cream-400 mt-1">Verify your National ID so HR can link your work history to your account.</p>
        </div>
        <span @class([
            'rounded-full px-2.5 py-0.5 text-[11px] font-medium whitespace-nowrap',
            'bg-cream-200 text-ink-700 dark:bg-ink-700 dark:text-cream-200' => $nid === 'unset',
            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200' => $nid === 'pending',
            'bg-moss-500/15 text-moss-700 dark:text-moss-500' => $nid === 'verified',
            'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-200' => $nid === 'rejected',
        ])>{{ ucfirst($nid) }}</span>
    </div>

    @if ($nid === 'verified')
        <div class="mt-4 rounded-lg border border-moss-500/30 bg-moss-500/10 px-4 py-3 text-sm text-moss-700 dark:text-moss-500">
            <x-icon name="check" class="inline h-4 w-4"/>
            Verified on {{ $user->national_id_verified_at?->format('Y-m-d') }} · National ID
            <code class="font-mono ml-1">{{ $user->national_id }}</code> is locked.
        </div>
    @elseif ($nid === 'pending')
        <div class="mt-4 rounded-lg border border-amber-300/40 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-900/20 dark:text-amber-200">
            We've received your ID photo. An administrator will review it shortly.
        </div>
    @elseif ($nid === 'rejected')
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="font-medium">Your previous submission was rejected.</p>
            @if ($user->national_id_rejection_reason)
                <p class="mt-1">{{ $user->national_id_rejection_reason }}</p>
            @endif
            <p class="mt-2">Please re-upload a clearer photo below.</p>
        </div>
    @endif

    @if (!$locked)
    <form method="POST" action="{{ route('profile.identity') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
        @csrf
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">National ID (Kenyan, 7–8 digits)</label>
            <input name="national_id" required pattern="\d{7,8}" value="{{ old('national_id', $user->national_id) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Photo of your ID</label>
            <input name="photo" type="file" required accept="image/jpeg,image/png,image/webp"
                   class="mt-1 block w-full text-sm text-ink-700 file:mr-4 file:rounded-lg file:border-0 file:bg-clay-600 file:px-3 file:py-2 file:text-white hover:file:bg-clay-700 dark:text-cream-200"/>
            <p class="mt-1 text-xs text-cream-400">JPG/PNG/WEBP, max 6 MB. Make sure the ID number, photo, and name are readable.</p>
        </div>

        <label class="flex gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded text-clay-600 focus:ring-clay-500"/>
            <span class="text-ink-700 dark:text-cream-200">
                I confirm this ID belongs to me. I understand HR Assist will review the photo and
                <strong>permanently delete it from disk</strong> immediately after the review,
                regardless of the outcome.
            </span>
        </label>

        @if ($errors->has('national_id') || $errors->has('photo') || $errors->has('consent'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif

        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">
            Submit for verification
        </button>
    </form>
    @endif
</section>

{{-- ============================================================ Profile info --}}
<form method="POST" action="{{ route('profile.update') }}"
      class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    @csrf @method('PATCH')
    <h2 class="font-serif text-lg">Profile information</h2>

    @if ($errors->any() && !$errors->has('current_password') && !$errors->has('code')
            && !$errors->has('photo') && !$errors->has('consent') && !$errors->has('confirm_phrase'))
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">First name</label>
            <input name="first_name" value="{{ old('first_name', $user->first_name) }}" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Last name</label>
            <input name="last_name" value="{{ old('last_name', $user->last_name) }}" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Email</label>
            <input name="email" type="email" value="{{ old('email', $user->email) }}" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Phone</label>
            <input name="phone" value="{{ old('phone', $user->phone) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">
                National ID @if ($locked)<span class="ml-1 normal-case text-cream-400">(locked)</span>@endif
            </label>
            <input name="national_id" value="{{ $user->national_id }}"
                   @disabled($locked)
                   pattern="\d{7,8}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700 disabled:bg-cream-100 disabled:text-cream-400 disabled:cursor-not-allowed dark:disabled:bg-ink-900"/>
            @if ($locked)
                <p class="mt-1 text-xs text-cream-400">Verified IDs are locked. Use the support flow to dispute a verified ID.</p>
            @else
                <p class="mt-1 text-xs text-cream-400">To change your ID, submit a new ID photo above for re-verification.</p>
            @endif
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Save changes</button>
    </div>
</form>

{{-- ============================================================ Password --}}
<form method="POST" action="{{ route('profile.password') }}"
      class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    @csrf
    <h2 class="font-serif text-lg">Password</h2>
    <p class="text-xs text-cream-400 mt-1">Min 12 chars · upper + lower + digit + symbol.</p>

    @if ($errors->has('current_password') || $errors->has('password'))
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Current password</label>
            <input name="current_password" type="password" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">New password</label>
            <input name="password" type="password" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Confirm</label>
            <input name="password_confirmation" type="password" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Update password</button>
    </div>
</form>

{{-- ============================================================ 2FA --}}
<div class="rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <h2 class="font-serif text-lg">Two-factor authentication</h2>

    @if ($user->hasTwoFactor())
        <p class="text-sm text-moss-700 dark:text-moss-500 mt-2 inline-flex items-center gap-1">
            <x-icon name="check" class="h-4 w-4"/> 2FA is enabled.
        </p>
        <form method="POST" action="{{ route('profile.2fa.disable') }}" class="mt-4 space-y-3 max-w-sm">
            @csrf
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">Confirm with current password</label>
                <input name="current_password" type="password" required
                       class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <button class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-100">
                Disable 2FA
            </button>
        </form>

    @elseif ($tfaInfo)
        <p class="text-xs text-cream-400 mt-1">Scan the QR code with Google Authenticator / 1Password / Authy, then enter the 6-digit code below.</p>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-[auto_1fr] gap-5 items-start">
            <div class="rounded-xl bg-white p-3 border border-cream-200 dark:bg-cream-50">
                @if ($tfaQrSvg)
                    {!! $tfaQrSvg !!}
                @else
                    <p class="p-6 text-xs text-cream-400">QR rendering unavailable.</p>
                @endif
            </div>
            <div class="space-y-2 text-sm">
                <p class="text-cream-400">Or enter the secret manually:</p>
                <code class="block break-all font-mono rounded bg-cream-100 px-3 py-2 text-xs dark:bg-ink-900">{{ $tfaInfo['secret'] }}</code>
                <p class="text-xs text-cream-400 mt-2">Account label: <code>{{ config('app.name', 'HR Assist') }}:{{ $user->email }}</code></p>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.2fa.confirm') }}" class="mt-5 flex gap-2 items-end">
            @csrf
            <div>
                <label class="block text-[11px] uppercase tracking-widest text-cream-400">6-digit code</label>
                <input name="code" inputmode="numeric" pattern="\d{6}" required autocomplete="one-time-code"
                       class="mt-1 rounded-lg border-cream-200 bg-white shadow-sm font-mono text-lg tracking-widest w-32 focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
            </div>
            <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Confirm & enable</button>
        </form>
        @if ($errors->has('code'))
            <p class="mt-2 text-sm text-rose-700">{{ $errors->first('code') }}</p>
        @endif

    @else
        <p class="text-xs text-cream-400 mt-1">Add a second factor to your account using a TOTP app.</p>
        <form method="POST" action="{{ route('profile.2fa.enable') }}" class="mt-4">
            @csrf
            <button class="rounded-lg bg-ink-800 px-4 py-2 text-sm font-medium text-white hover:bg-ink-700 dark:bg-cream-200 dark:text-ink-900 dark:hover:bg-cream-100">
                Set up 2FA
            </button>
        </form>
    @endif
</div>

{{-- ============================================================ Danger zone --}}
<div class="rounded-2xl border border-rose-200/60 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-rose-900/40"
     x-data="{ open: false }">
    <h2 class="font-serif text-lg text-rose-700 dark:text-rose-300">Danger zone</h2>
    <p class="mt-1 text-sm text-cream-400">
        Deleting your account removes your sign-in and your link to your work history. The work history records
        themselves remain in HR Assist (they belong to your National ID, not your account) and are still subject to
        verification by HR.
    </p>

    <button x-show="!open" @click="open = true" type="button"
            class="mt-4 rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-100">
        Delete my account
    </button>

    <form x-show="open" x-cloak method="POST" action="{{ route('profile.destroy') }}"
          class="mt-4 space-y-3 max-w-md">
        @csrf @method('DELETE')

        @if ($errors->has('current_password') || $errors->has('confirm_phrase'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif

        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Confirm with current password</label>
            <input name="current_password" type="password" required
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-rose-500 focus:ring-rose-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Type <code>DELETE</code> to proceed</label>
            <input name="confirm_phrase" required pattern="DELETE"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-rose-500 focus:ring-rose-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div class="flex gap-2">
            <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">
                Permanently delete my account
            </button>
            <button type="button" @click="open = false"
                    class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">
                Cancel
            </button>
        </div>
    </form>
</div>

</div>
@endsection
