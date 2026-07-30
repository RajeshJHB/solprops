@extends('layouts.app')

@section('title', 'Add unit')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-2 text-2xl font-bold text-slate-900">
        {{ $property->unit_configuration === \App\Enums\UnitConfiguration::Single ? 'Single unit details' : 'Add unit' }}
    </h1>
    <p class="mb-6 text-sm text-slate-600">{{ $property->building_name }} ({{ $property->building_nick_name }})</p>

    <form method="POST" action="{{ route('units.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('units._form', [
            'lockProperty' => true,
            'property' => $property,
            'backUrl' => route('property-details.show', $property),
            'backLabel' => 'Cancel',
        ])
    </form>
</div>
@endsection
