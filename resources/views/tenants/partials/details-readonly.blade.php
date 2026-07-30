{{-- Read-only layout mirrors tenants._form field order and grid. --}}
<div class="space-y-4">
    <div class="grid gap-3 md:grid-cols-4">
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">Title</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->title?->label() ?: '—' }}</p>
        </div>
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">Name</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->name ?: '—' }}</p>
        </div>
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">Middle name</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->middle_name ?: '—' }}</p>
        </div>
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">Surname</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->surname ?: '—' }}</p>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">Primary phone</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->primary_phone ?: '—' }}</p>
        </div>
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">Email</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->email ?: '—' }}</p>
        </div>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">ID type</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->id_type?->label() ?: '—' }}</p>
        </div>
        <div>
            <p class="mb-1 text-sm font-medium text-slate-700">ID number</p>
            <p class="rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->id_number ?: '—' }}</p>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Company tenant (optional)</p>
        <div class="grid gap-3 md:grid-cols-3">
            <div class="md:col-span-3">
                <p class="mb-1 text-sm font-medium text-slate-700">Company name</p>
                <p class="rounded-lg border border-transparent bg-white px-3 py-2 text-sm text-slate-900">{{ $tenant->company_name ?: '—' }}</p>
            </div>
            <div>
                <p class="mb-1 text-sm font-medium text-slate-700">Registration number</p>
                <p class="rounded-lg border border-transparent bg-white px-3 py-2 text-sm text-slate-900">{{ $tenant->company_registration_number ?: '—' }}</p>
            </div>
            <div>
                <p class="mb-1 text-sm font-medium text-slate-700">Tax number</p>
                <p class="rounded-lg border border-transparent bg-white px-3 py-2 text-sm text-slate-900">{{ $tenant->tax_number ?: '—' }}</p>
            </div>
        </div>
    </div>

    <div>
        <p class="mb-1 text-sm font-medium text-slate-700">Work address</p>
        <p class="min-h-[2.5rem] whitespace-pre-wrap rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->work_address ?: '—' }}</p>
    </div>
    <div>
        <p class="mb-1 text-sm font-medium text-slate-700">Other address</p>
        <p class="min-h-[2.5rem] whitespace-pre-wrap rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->other_address ?: '—' }}</p>
    </div>
    <div>
        <p class="mb-1 text-sm font-medium text-slate-700">Reference</p>
        <p class="min-h-[2.5rem] whitespace-pre-wrap rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->reference ?: '—' }}</p>
    </div>
    <div>
        <p class="mb-1 text-sm font-medium text-slate-700">Other Information</p>
        <p class="min-h-[4rem] whitespace-pre-wrap rounded-lg border border-transparent bg-slate-50 px-3 py-2 text-sm text-slate-900">{{ $tenant->other_information ?: '—' }}</p>
    </div>
</div>
