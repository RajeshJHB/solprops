@php
    use App\Enums\IdDocumentType;
    $tenant = $tenant ?? null;
@endphp
<div class="space-y-4">
    <div class="grid gap-3 md:grid-cols-4">
        @include('partials.title-select', ['titleModel' => $tenant])
        <div>
            <label class="mb-1 block text-sm font-medium">Name *</label>
            <input name="name" value="{{ old('name', $tenant?->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Middle name</label>
            <input name="middle_name" value="{{ old('middle_name', $tenant?->middle_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Surname *</label>
            <input name="surname" value="{{ old('surname', $tenant?->surname) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium">Primary phone</label>
            <input name="primary_phone" value="{{ old('primary_phone', $tenant?->primary_phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Email</label>
            <input type="email" name="email" value="{{ old('email', $tenant?->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium">ID type</label>
            <select name="id_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">—</option>
                @foreach(IdDocumentType::cases() as $idType)
                    <option value="{{ $idType->value }}" @selected(old('id_type', $tenant?->id_type?->value) === $idType->value)>{{ $idType->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">ID number</label>
            <input name="id_number" value="{{ old('id_number', $tenant?->id_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Company tenant (optional)</p>
        <div class="grid gap-3 md:grid-cols-3">
            <div class="md:col-span-3">
                <label class="mb-1 block text-sm font-medium">Company name</label>
                <input name="company_name" value="{{ old('company_name', $tenant?->company_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Registration number</label>
                <input name="company_registration_number" value="{{ old('company_registration_number', $tenant?->company_registration_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Tax number</label>
                <input name="tax_number" value="{{ old('tax_number', $tenant?->tax_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium">Work address</label>
        <textarea name="work_address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('work_address', $tenant?->work_address) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Other address</label>
        <textarea name="other_address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('other_address', $tenant?->other_address) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Reference</label>
        <textarea name="reference" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('reference', $tenant?->reference) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Other Information</label>
        <textarea name="other_information" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('other_information', $tenant?->other_information) }}</textarea>
    </div>

    @unless($tenant)
        <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-600">
            Save this tenant first, then open Edit to upload attachments (credit checks, ID copies, etc.).
        </p>
    @endunless
</div>
@unless($tenant)
    <p class="mt-4 text-sm text-slate-500">After saving, add extra contacts and occupants on the tenant page.</p>
@endunless
