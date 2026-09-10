@extends('layouts.app')

@section('title', 'Add unit')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-2 text-2xl font-bold text-slate-900">
        Add unit lease
    </h1>
    <p class="mb-6 text-sm text-slate-600">
        {{ $property->building_name }} ({{ $property->building_nick_name }})
        · Set property name and billing ref on the
        <a href="{{ route('properties.edit', $property) }}" class="font-medium text-brand-hover hover:underline">building page</a>
        after saving.
    </p>

    <form method="POST" action="{{ route('units.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('units._form', [
            'lockProperty' => true,
            'property' => $property,
            'leaseMode' => 'edit',
            'backUrl' => route('property-details.index'),
            'backLabel' => 'Cancel',
        ])
    </form>
</div>
@endsection
