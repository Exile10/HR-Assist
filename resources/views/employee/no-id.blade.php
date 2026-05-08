@extends('layouts.app')
@section('title', 'Link your National ID')
@section('breadcrumbs', 'Employee · Profile')
@section('heading', 'Link your National ID')

@section('content')
<div class="max-w-xl rounded-2xl border border-cream-200 bg-white p-6 shadow-soft dark:bg-ink-800 dark:border-ink-700">
    <p class="text-sm text-ink-700 dark:text-cream-100">
        Your account is not yet linked to a National ID, so we cannot display any work-history records.
    </p>
    <p class="mt-3 text-sm text-cream-400">
        Edit your profile to add your Kenyan National ID. We will verify it against the
        National Registration Bureau and link any matching employment records to your account.
    </p>
</div>
@endsection
