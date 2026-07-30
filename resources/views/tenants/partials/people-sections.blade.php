@php
    use App\Enums\TenantPersonKind;

    /** @var \App\Models\Tenant $tenant */
    $editable = $editable ?? false;
    $openKind = old('kind');
    $editingPersonId = old('editing_person_id');
@endphp

@if($editable)
    <div class="mt-6 space-y-6">
        @foreach([
            ['kind' => TenantPersonKind::Contact, 'people' => $tenant->contacts],
            ['kind' => TenantPersonKind::Occupant, 'people' => $tenant->occupants],
        ] as $section)
            @php
                $kind = $section['kind'];
                $people = $section['people'];
                $addFormOpen = $openKind === $kind->value && blank($editingPersonId);
            @endphp
            <div data-people-section="{{ $kind->value }}">
                <h2 class="mb-2 text-sm font-semibold text-slate-700">{{ $kind->label() }}s</h2>

                <ul class="mb-3 space-y-2 text-sm">
                    @forelse($people as $person)
                        @php
                            $editFormOpen = (string) $editingPersonId === (string) $person->id;
                        @endphp
                        <li class="space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                <div>
                                    <p class="font-medium">{{ $person->displayName() }}</p>
                                    <p class="text-slate-600">{{ $person->phone ?: 'No phone' }}@if($person->email) · {{ $person->email }}@endif</p>
                                    @if($person->id_type || $person->id_number)
                                        <p class="text-slate-600">{{ $person->id_type?->label() ?: 'ID' }}: {{ $person->id_number ?: '—' }}</p>
                                    @endif
                                    @if($person->note)
                                        <p class="text-slate-500">{{ $person->note }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        data-people-edit
                                        data-person-id="{{ $person->id }}"
                                        @class(['text-brand-hover hover:underline', 'hidden' => $editFormOpen])
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('tenants.people.destroy', [$tenant, $person]) }}" onsubmit="return confirm('Remove this {{ strtolower($kind->label()) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-600 hover:underline">Remove</button>
                                    </form>
                                </div>
                            </div>

                            <div data-people-edit-form data-person-id="{{ $person->id }}" @class(['hidden' => ! $editFormOpen])>
                                <form method="POST" action="{{ route('tenants.people.update', [$tenant, $person]) }}" class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="editing_person_id" value="{{ $person->id }}">
                                    @include('tenants.partials.person-fields', [
                                        'person' => $person,
                                        'useOld' => $editFormOpen,
                                    ])
                                    <div class="flex flex-wrap gap-3">
                                        <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">
                                            Save {{ strtolower($kind->label()) }}
                                        </button>
                                        <button type="button" data-people-edit-cancel class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="text-slate-500">None yet.</li>
                    @endforelse
                </ul>

                <div data-people-form @class(['hidden' => ! $addFormOpen])>
                    <form method="POST" action="{{ route('tenants.people.store', $tenant) }}" class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                        @csrf
                        <input type="hidden" name="kind" value="{{ $kind->value }}">
                        @include('tenants.partials.person-fields', [
                            'person' => null,
                            'useOld' => $addFormOpen,
                        ])
                        <div class="flex flex-wrap gap-3">
                            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">
                                Save {{ strtolower($kind->label()) }}
                            </button>
                            <button type="button" data-people-cancel class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@else
    @foreach([
        ['kind' => TenantPersonKind::Contact, 'people' => $tenant->contacts],
        ['kind' => TenantPersonKind::Occupant, 'people' => $tenant->occupants],
    ] as $section)
        @php
            $kind = $section['kind'];
            $people = $section['people'];
        @endphp
        <div class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-lg font-semibold">{{ $kind->label() }}s</h2>
            <ul class="space-y-2 text-sm">
                @forelse($people as $person)
                    <li class="rounded-lg border border-slate-100 px-3 py-2">
                        <p class="font-medium">{{ $person->displayName() }}</p>
                        <p class="text-slate-600">{{ $person->phone ?: 'No phone' }}@if($person->email) · {{ $person->email }}@endif</p>
                        @if($person->id_type || $person->id_number)
                            <p class="text-slate-600">{{ $person->id_type?->label() ?: 'ID' }}: {{ $person->id_number ?: '—' }}</p>
                        @endif
                        @if($person->note)
                            <p class="text-slate-500">{{ $person->note }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-slate-500">None yet.</li>
                @endforelse
            </ul>
        </div>
    @endforeach
@endif
