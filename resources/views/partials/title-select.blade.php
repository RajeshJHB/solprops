@php
    use App\Enums\PersonTitle;
    $selectedTitle = old('title', $titleModel?->title?->value ?? null);
@endphp
<div>
    <label class="mb-1 block text-sm font-medium">Title</label>
    <select name="title" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        <option value="">—</option>
        @foreach(PersonTitle::cases() as $title)
            <option value="{{ $title->value }}" @selected($selectedTitle === $title->value)>{{ $title->label() }}</option>
        @endforeach
    </select>
</div>
