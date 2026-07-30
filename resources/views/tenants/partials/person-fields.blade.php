@php
    use App\Enums\IdDocumentType;
    use App\Enums\PersonTitle;

    /** @var \App\Models\TenantPerson|null $person */
    $person = $person ?? null;
    $useOld = (bool) ($useOld ?? false);
    $value = function (string $field, mixed $fallback = '') use ($useOld, $person) {
        if ($useOld) {
            return old($field, $fallback);
        }

        if ($person === null) {
            return $fallback;
        }

        $attribute = $person->{$field};

        if ($attribute instanceof \BackedEnum) {
            return $attribute->value;
        }

        return $attribute ?? $fallback;
    };
@endphp
<div class="grid gap-3 md:grid-cols-4">
    <div>
        <label class="mb-1 block text-sm font-medium">Title</label>
        <select name="title" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">—</option>
            @foreach(PersonTitle::cases() as $title)
                <option value="{{ $title->value }}" @selected($value('title') === $title->value)>{{ $title->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Name *</label>
        <input name="name" value="{{ $value('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Middle name</label>
        <input name="middle_name" value="{{ $value('middle_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Surname *</label>
        <input name="surname" value="{{ $value('surname') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>
<div class="grid gap-3 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Phone</label>
        <input name="phone" value="{{ $value('phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Email</label>
        <input type="email" name="email" value="{{ $value('email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>
<div class="grid gap-3 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">ID type</label>
        <select name="id_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">—</option>
            @foreach(IdDocumentType::cases() as $idType)
                <option value="{{ $idType->value }}" @selected($value('id_type') === $idType->value)>{{ $idType->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">ID number</label>
        <input name="id_number" value="{{ $value('id_number') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>
<div>
    <label class="mb-1 block text-sm font-medium">Note</label>
    <textarea name="note" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $value('note') }}</textarea>
</div>
