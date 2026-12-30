@extends('layouts.app')

@section('title', 'Create staff account')

@php
    $user = auth()->user();
    $sidebarCount = \App\Models\User::query()->manageableBy($user)->count();
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <a href="{{ route('admin.staff.index') }}" class="font-medium text-slate-600 hover:text-slate-900">Staff accounts</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="font-medium text-slate-800">Create account</span>
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Staff accounts"
        title="Create a staff account"
        :subtitle="$user->isSuperAdmin()
            ? 'Add an admin or an organiser. Organisers must be linked to an organisation.'
            : 'Add an admin or organiser to '.($user->organisation?->name ?? 'your organisation').'.'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.staff.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" /> Back to staff</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('admin.staff.store') }}" class="mt-7" novalidate>
        @csrf
        @include('admin.staff._form', ['staff' => null, 'actor' => $user, 'organisations' => $organisations])
    </form>
@endsection
