@extends('layouts.app')

@section('title', 'Edit event')

@php
    $prefix = $portal.'.events';
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">Events</span>
        <span class="mx-1.5 text-slate-300">/</span>
        {{ $event->title }}
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Event builder"
        :title="'Edit '.$event->title"
        subtitle="Changing the schedule rebuilds the dates. Dates that already have bookings are left as they are."
    >
        <x-slot:actions>
            <a href="{{ route($prefix.'.show', $event) }}" class="btn btn-secondary"><x-icon name="arrow-left" /> Back to event</a>
        </x-slot:actions>
    </x-page-header>

    @include('events._form', [
        'action' => route($prefix.'.update', $event),
        'method' => 'PATCH',
        'submitLabel' => 'Save changes',
        'cancelUrl' => route($prefix.'.show', $event),
    ])
@endsection
