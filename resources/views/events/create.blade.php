@extends('layouts.app')

@section('title', 'New event')

@php
    $prefix = $portal.'.events';
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">Events</span>
        <span class="mx-1.5 text-slate-300">/</span>
        New event
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Event builder"
        title="Create an event"
        subtitle="Set the details, choose whether it runs once or repeats, and add the time slots customers can book."
    >
        <x-slot:actions>
            <a href="{{ route($prefix.'.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" /> Back to events</a>
        </x-slot:actions>
    </x-page-header>

    @include('events._form', [
        'action' => route($prefix.'.store'),
        'method' => 'POST',
        'submitLabel' => 'Create event',
        'cancelUrl' => route($prefix.'.index'),
    ])
@endsection
