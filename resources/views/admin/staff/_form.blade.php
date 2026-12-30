@php
    $staff = $staff ?? null;
    $editing = $staff !== null;
    $currentRole = old('role', $staff?->role?->value ?? 'organiser');
    $currentOrganisation = old('organisation_id', $staff?->organisation_id);
    $isSuperAdmin = $actor->isSuperAdmin();
@endphp

<div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
    <div class="space-y-6">
        {{-- Account details --}}
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Account details</h2>
                    <p class="mt-0.5 text-xs text-muted">The person signs in with this email address.</p>
                </div>
            </div>
            <div class="card-body grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $staff?->name) }}" required autocomplete="off"
                        class="form-input @error('name') is-invalid @enderror" placeholder="e.g. Amara Okafor">
                    <x-field-error name="name" />
                </div>

                <div>
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $staff?->email) }}" required autocomplete="off"
                        class="form-input @error('email') is-invalid @enderror" placeholder="name@company.com">
                    <x-field-error name="email" />
                </div>

                <div>
                    <label for="phone" class="form-label">Phone <span class="font-normal text-muted">(optional)</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $staff?->phone) }}" autocomplete="off"
                        class="form-input @error('phone') is-invalid @enderror" placeholder="+1 (555) 000-0000">
                    <x-field-error name="phone" />
                </div>
            </div>
        </section>

        {{-- Account type --}}
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Account type</h2>
                    <p class="mt-0.5 text-xs text-muted">Admins manage staff. Organisers manage the customers of their organisation.</p>
                </div>
            </div>
            <div class="card-body">
                <div data-role-picker>
                    <input type="hidden" name="role" value="{{ $currentRole }}">

                    <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Account type">
                        @foreach ([
                            ['value' => 'organiser', 'title' => 'Organiser', 'icon' => 'briefcase', 'copy' => 'Sees only the customers related to their organisation.'],
                            ['value' => 'admin', 'title' => 'Admin', 'icon' => 'shield', 'copy' => $isSuperAdmin ? 'Manages admins and organisers. Optionally tied to one organisation.' : 'Manages admins and organisers within your organisation.'],
                        ] as $option)
                            <button type="button" data-role-option="{{ $option['value'] }}" role="radio" aria-checked="{{ $currentRole === $option['value'] ? 'true' : 'false' }}"
                                class="relative flex items-start gap-3 rounded-xl border-2 border-line bg-white p-4 text-left transition hover:border-brand-300">
                                <span class="mt-0.5 flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                    <x-icon :name="$option['icon']" class="w-[1.125rem] h-[1.125rem]" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900">{{ $option['title'] }}</span>
                                    <span class="mt-1 block text-xs leading-relaxed text-muted">{{ $option['copy'] }}</span>
                                </span>
                                <span class="absolute right-3 top-3 flex h-5 w-5 items-center justify-center rounded-full bg-brand-600 text-white opacity-0 transition scale-75" data-role-check>
                                    <svg viewBox="0 0 24 24" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-4 flex items-start gap-2.5 rounded-xl bg-slate-50 px-3.5 py-3 text-xs leading-relaxed text-slate-600">
                        <x-icon name="info" class="w-4 h-4 flex-none mt-px text-slate-400" />
                        <p>Super admin and customer accounts cannot be created here. Customers create their own account through the public sign up page.</p>
                    </div>
                    <x-field-error name="role" />
                </div>
            </div>
        </section>

        {{-- Password --}}
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ $editing ? 'Reset password' : 'Sign in password' }}</h2>
                    <p class="mt-0.5 text-xs text-muted">
                        {{ $editing ? 'Leave both fields empty to keep the current password.' : 'Share this with the person so they can sign in. They can change it later.' }}
                    </p>
                </div>
            </div>
            <div class="card-body grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="form-label">{{ $editing ? 'New password' : 'Password' }}</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="new-password" @if(! $editing) required @endif
                            class="form-input !pr-11 @error('password') is-invalid @enderror" placeholder="At least 8 characters">
                        <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-600" data-password-toggle="password" aria-label="Show password">
                            <x-icon name="eye" class="w-[1.125rem] h-[1.125rem]" data-eye />
                            <x-icon name="eye-off" class="w-[1.125rem] h-[1.125rem] hidden" data-eye-off />
                        </button>
                    </div>
                    <x-field-error name="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @if(! $editing) required @endif
                        class="form-input" placeholder="Repeat the password">
                </div>
            </div>
        </section>
    </div>

    {{-- Sidebar: organisation & actions --}}
    <aside class="space-y-6">
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Organisation</h2>
                    <p class="mt-0.5 text-xs text-muted">Links this account to an organisation.</p>
                </div>
            </div>
            <div class="card-body">
                @if ($isSuperAdmin)
                    <label for="organisation_id" class="form-label">Organisation</label>
                    <select id="organisation_id" name="organisation_id" class="form-select @error('organisation_id') is-invalid @enderror">
                        <option value="">No organisation (platform-wide)</option>
                        @foreach ($organisations as $organisation)
                            <option value="{{ $organisation->id }}" @selected((string) $currentOrganisation === (string) $organisation->id)>{{ $organisation->name }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint">Required for organisers — they only see customers of the organisation they belong to. Admins can be left platform-wide.</p>
                    <x-field-error name="organisation_id" />
                @else
                    <div class="flex items-center gap-3 rounded-xl border border-line bg-canvas p-3">
                        <x-org-avatar :organisation="$actor->organisation" size="md" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $actor->organisation?->name ?? 'No organisation' }}</p>
                            <p class="text-xs text-muted">Accounts you create belong here</p>
                        </div>
                    </div>
                    @if ($actor->organisation_id)
                        <input type="hidden" name="organisation_id" value="{{ $actor->organisation_id }}">
                    @endif
                    <p class="form-hint">Organisers will only see customers related to {{ $actor->organisation?->name ?? 'your organisation' }}. Admins will only manage staff inside it.</p>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-brand-100 bg-brand-50/70 p-5">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm">
                    <x-icon name="shield-check" class="w-4 h-4" />
                </span>
                <h3 class="text-sm font-semibold text-brand-900">Access summary</h3>
            </div>
            <ul class="mt-3.5 space-y-2 text-xs leading-relaxed text-brand-900/80">
                <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 flex-none rounded-full bg-brand-500"></span><span><strong class="font-semibold">Admins</strong> create and manage admin &amp; organiser accounts.</span></li>
                <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 flex-none rounded-full bg-brand-500"></span><span><strong class="font-semibold">Organisers</strong> only see customers of their own organisation.</span></li>
                <li class="flex gap-2"><span class="mt-1.5 h-1 w-1 flex-none rounded-full bg-brand-500"></span><span><strong class="font-semibold">Customers</strong> sign up themselves and see only their own account.</span></li>
            </ul>
        </section>

        <div class="flex flex-col gap-2.5">
            <button type="submit" class="btn btn-primary btn-lg w-full">
                <x-icon name="check-circle" /> {{ $editing ? 'Save changes' : 'Create account' }}
            </button>
            <a href="{{ $editing ? route('admin.staff.show', $staff) : route('admin.staff.index') }}" class="btn btn-secondary w-full">Cancel</a>
        </div>
    </aside>
</div>
