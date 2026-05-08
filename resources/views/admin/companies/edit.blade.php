@extends('layouts.app')
@section('title', 'Edit · ' . $company->legal_name)
@section('breadcrumbs', 'Companies · Edit · ' . $company->legal_name)
@section('heading', 'Edit company')

@section('content')
<form method="POST" action="{{ route('admin.companies.update', $company) }}"
      class="max-w-2xl rounded-2xl border border-cream-200 bg-white shadow-soft p-6 space-y-5 dark:bg-ink-800 dark:border-ink-700">
    @csrf @method('PATCH')

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Legal name</label>
            <input name="legal_name" required value="{{ old('legal_name', $company->legal_name) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Trading name</label>
            <input name="trading_name" value="{{ old('trading_name', $company->trading_name) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Registration #</label>
            <input name="registration_number" value="{{ old('registration_number', $company->registration_number) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Tax ID</label>
            <input name="tax_id" value="{{ old('tax_id', $company->tax_id) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Industry</label>
            <input name="industry" value="{{ old('industry', $company->industry) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Country</label>
            <input name="country" maxlength="2" value="{{ old('country', $company->country) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm uppercase font-mono focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">City</label>
            <input name="city" value="{{ old('city', $company->city) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Contact email</label>
            <input name="contact_email" type="email" value="{{ old('contact_email', $company->contact_email) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-widest text-cream-400">Contact phone</label>
            <input name="contact_phone" value="{{ old('contact_phone', $company->contact_phone) }}"
                   class="mt-1 w-full rounded-lg border-cream-200 bg-white shadow-sm focus:border-clay-500 focus:ring-clay-500 dark:bg-ink-900 dark:border-ink-700"/>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2">
        <a href="{{ route('admin.companies.show', $company) }}"
           class="rounded-lg border border-cream-200 bg-white px-4 py-2 text-sm hover:bg-cream-100 dark:border-ink-700 dark:bg-ink-800 dark:hover:bg-ink-700">Cancel</a>
        <button class="rounded-lg bg-clay-600 px-4 py-2 text-sm font-medium text-white hover:bg-clay-700">Save changes</button>
    </div>
</form>
@endsection
