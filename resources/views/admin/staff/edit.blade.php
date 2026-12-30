@extends('layouts.app')

@section('title', 'Edit '.$staff->name)

@php
    $user = auth()->user();
    $sidebarCount = \App\Models\User::query()->manageableBy($user)->count();
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <a href="{{ route('admin.staff.index') }}" class="font-medium text-slate-600 hover:text-slate-900">Staff accounts</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <a href="{{ route('admin.staff.show', $staff) }}" class="font-medium text-slate-600 hover:text-slate-900">{{ $staff->name }}</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="font-medium text-slate-800">Edit</span>
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Staff accounts"
        :title="'Edit '.$staff->name"
        subtitle="Update account details, change the account type or assign a new password."
    >
        <x-slot:actions>
            <a href="{{ route('admin.staff.show', $staff) }}" class="btn btn-secondary"><x-icon name="arrow-left" /> Back to profile</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('admin.staff.update', $staff) }}" class="mt-7" novalidate>
        @csrf
        @method('PATCH')
        @include('admin.staff._form', ['staff' => $staff, 'actor' => $user, 'organisations' => $organisations])
    </form>
@endsection
