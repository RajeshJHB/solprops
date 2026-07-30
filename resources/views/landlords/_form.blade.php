@php
    $landlord = $landlord ?? null;
@endphp
<div class="grid gap-3 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Unique code *</label>
        <input name="unique_code" value="{{ old('unique_code', $landlord?->unique_code) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
    </div>
    @include('partials.title-select', ['titleModel' => $landlord])
    <div>
        <label class="mb-1 block text-sm font-medium">Company name</label>
        <input name="company_name" value="{{ old('company_name', $landlord?->company_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">First name *</label>
        <input name="first_name" value="{{ old('first_name', $landlord?->first_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Middle name</label>
        <input name="middle_name" value="{{ old('middle_name', $landlord?->middle_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Surname *</label>
        <input name="surname" value="{{ old('surname', $landlord?->surname) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Telephone</label>
        <input name="telephone" value="{{ old('telephone', $landlord?->telephone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Email</label>
        <input type="email" name="email" value="{{ old('email', $landlord?->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Company registration</label>
        <input name="company_registration_number" value="{{ old('company_registration_number', $landlord?->company_registration_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">VAT number</label>
        <input name="vat_number" value="{{ old('vat_number', $landlord?->vat_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Postal address</label>
        <textarea name="postal_address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('postal_address', $landlord?->postal_address) }}</textarea>
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Physical address</label>
        <textarea name="physical_address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('physical_address', $landlord?->physical_address) }}</textarea>
    </div>
</div>
