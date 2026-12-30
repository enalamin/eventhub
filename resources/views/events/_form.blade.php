@php
    $prefix = $portal.'.events';
    $isSuperAdmin = auth()->user()->isSuperAdmin();
    $selectedDays = old('recurrence_days', $event->recurrence_days ?? []);
    $template = collect(old('sessions', $event->sessionTemplate()))->map(function (array $session) {
        // Old input keeps the raw price, the stored template keeps cents.
        $cents = array_key_exists('price_cents', $session)
            ? (int) $session['price_cents']
            : (int) round(((float) ($session['price'] ?? 0)) * 100);

        return [
            'title' => $session['title'] ?? '',
            'description' => $session['description'] ?? null,
            'starts_at' => $session['starts_at'] ?? '09:00',
            'ends_at' => $session['ends_at'] ?? '10:00',
            'price_cents' => $cents,
            'capacity' => $session['capacity'] ?? null,
        ];
    })->values()->all();
    $weekdays = [
        1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun',
    ];
@endphp

<form method="POST" action="{{ $action }}" class="mt-7 space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <x-alert variant="error">
            <p class="font-semibold">Please fix the following before saving:</p>
            <ul class="mt-1.5 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- Basics --}}
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Event details</h2>
                <p class="mt-0.5 text-xs text-muted">What the event is and where it happens</p>
            </div>
        </div>
        <div class="card-body space-y-5">
            <div>
                <label for="title" class="form-label">Event title <span class="text-rose-600">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title', $event->title) }}"
                    class="form-input @error('title') is-invalid @enderror" required maxlength="255"
                    placeholder="Spring Product Launch">
                <x-field-error name="title" />
            </div>

            <div>
                <label for="summary" class="form-label">Short summary</label>
                <input type="text" name="summary" id="summary" value="{{ old('summary', $event->summary) }}"
                    class="form-input @error('summary') is-invalid @enderror" maxlength="255"
                    placeholder="One line shown on the event card">
                <x-field-error name="summary" />
            </div>

            <div>
                <label for="description" class="form-label">Description</label>
                <textarea name="description" id="description" rows="5"
                    class="form-textarea @error('description') is-invalid @enderror"
                    placeholder="What happens at this event, who it is for, and anything attendees should know.">{{ old('description', $event->description) }}</textarea>
                <x-field-error name="description" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="venue" class="form-label">Venue</label>
                    <input type="text" name="venue" id="venue" value="{{ old('venue', $event->venue) }}"
                        class="form-input @error('venue') is-invalid @enderror" maxlength="255" placeholder="Riverside Conference Centre">
                    <x-field-error name="venue" />
                </div>
                <div>
                    <label for="city" class="form-label">City</label>
                    <input type="text" name="city" id="city" value="{{ old('city', $event->city) }}"
                        class="form-input @error('city') is-invalid @enderror" maxlength="255" placeholder="Manchester">
                    <x-field-error name="city" />
                </div>
            </div>

            <div>
                <label for="address" class="form-label">Street address</label>
                <input type="text" name="address" id="address" value="{{ old('address', $event->address) }}"
                    class="form-input @error('address') is-invalid @enderror" maxlength="255">
                <x-field-error name="address" />
            </div>

            @if ($isSuperAdmin)
                <div>
                    <label for="organisation_id" class="form-label">Organisation <span class="text-rose-600">*</span></label>
                    <select name="organisation_id" id="organisation_id"
                        class="form-select @error('organisation_id') is-invalid @enderror" required>
                        <option value="">Choose an organisation</option>
                        @foreach ($organisations as $organisation)
                            <option value="{{ $organisation->id }}" @selected((string) old('organisation_id', $event->organisation_id) === (string) $organisation->id)>
                                {{ $organisation->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="form-hint">The event belongs to this organisation and only its team can manage it.</p>
                    <x-field-error name="organisation_id" />
                </div>
            @endif
        </div>
    </section>

    {{-- Schedule --}}
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Schedule</h2>
                <p class="mt-0.5 text-xs text-muted">One-off or repeating — the dates are generated for you</p>
            </div>
        </div>
        <div class="card-body space-y-5">
            <div>
                <label for="recurrence_type" class="form-label">How often does it run? <span class="text-rose-600">*</span></label>
                <select name="recurrence_type" id="recurrence_type" class="form-select @error('recurrence_type') is-invalid @enderror" required
                    data-recurrence-select>
                    @foreach ($recurrenceTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('recurrence_type', $event->recurrence_type?->value) === $type->value)>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
                <x-field-error name="recurrence_type" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="start_date" class="form-label">First date <span class="text-rose-600">*</span></label>
                    <input type="date" name="start_date" id="start_date" value="{{ old('start_date', $event->start_date?->format('Y-m-d')) }}"
                        class="form-input @error('start_date') is-invalid @enderror" required>
                    <x-field-error name="start_date" />
                </div>
                <div>
                    <label for="end_date" class="form-label">Last date</label>
                    <input type="date" name="end_date" id="end_date" value="{{ old('end_date', $event->end_date?->format('Y-m-d')) }}"
                        class="form-input @error('end_date') is-invalid @enderror">
                    <p class="form-hint">Only needed for a one-off event that spans several days.</p>
                    <x-field-error name="end_date" />
                </div>
            </div>

            {{-- Recurrence controls. Only the fields belonging to the selected
                 rule are submitted; the script below disables the rest. --}}
            <div class="space-y-5 rounded-xl border border-line bg-canvas/60 p-4">
                <div>
                    <label for="recurrence_interval" class="form-label">Repeat every <span class="font-normal text-muted" data-interval-unit>—</span></label>
                    <div class="flex items-center gap-3">
                        <input type="number" name="recurrence_interval" id="recurrence_interval" min="1" max="365"
                            value="{{ old('recurrence_interval', $event->recurrence_interval ?? 1) }}"
                            class="form-input w-28 @error('recurrence_interval') is-invalid @enderror" data-recurrence-interval>
                        <span class="text-sm text-muted" data-interval-unit>—</span>
                    </div>
                    <p class="form-hint" data-interval-hint>Choose how often the event repeats.</p>
                    <x-field-error name="recurrence_interval" />
                </div>

                {{-- Weekly only --}}
                <div data-recurrence-panel="weekly" class="hidden">
                    <span class="form-label">On these days</span>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        @foreach ($weekdays as $number => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-white px-3 py-2 text-sm font-medium text-slate-700 has-checked:border-brand-500 has-checked:bg-brand-50 has-checked:text-brand-700">
                                <input type="checkbox" name="recurrence_days[]" value="{{ $number }}"
                                    @checked(in_array($number, array_map(fn ($day) => (int) $day, (array) $selectedDays)))
                                    class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="form-hint">Use an interval of 1 for every week and 2 for every other week (biweekly).</p>
                    <x-field-error name="recurrence_days" />
                </div>


            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="recurrence_count" class="form-label">Number of dates</label>
                    <input type="number" name="recurrence_count" id="recurrence_count" min="1" max="200"
                        value="{{ old('recurrence_count', $event->recurrence_count) }}"
                        class="form-input @error('recurrence_count') is-invalid @enderror" placeholder="12">
                    <x-field-error name="recurrence_count" />
                </div>
                <div>
                    <label for="recurrence_end_date" class="form-label">Or repeat until</label>
                    <input type="date" name="recurrence_end_date" id="recurrence_end_date"
                        value="{{ old('recurrence_end_date', $event->recurrence_end_date?->format('Y-m-d')) }}"
                        class="form-input @error('recurrence_end_date') is-invalid @enderror">
                    <x-field-error name="recurrence_end_date" />
                </div>
            </div>
            <p class="form-hint">Set either a number of dates or an end date. Leave both blank for a one-off event.</p>
        </div>
    </section>

    {{-- Sessions --}}
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Sessions &amp; time slots</h2>
                <p class="mt-0.5 text-xs text-muted">Copied onto every date of the event</p>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-add-session>
                <x-icon name="plus" class="w-4 h-4" /> Add session
            </button>
        </div>
        <div class="card-body space-y-4">
            <p class="text-xs text-muted">
                Each date of the event can hold several time slots. Customers can buy the whole event, a single date,
                or a single session.
            </p>

            <div data-session-list class="space-y-3">
                @forelse ($template as $index => $session)
                    <div data-session-row class="rounded-xl border border-line bg-canvas/50 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Session {{ $loop->iteration }}</p>
                            <button type="button" class="btn btn-ghost btn-sm text-rose-600" data-remove-session>
                                <x-icon name="trash" class="w-4 h-4" />
                            </button>
                        </div>

                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="form-label">Title <span class="text-rose-600">*</span></label>
                                <input type="text" name="sessions[{{ $index }}][title]" value="{{ $session['title'] }}"
                                    class="form-input" required maxlength="255" placeholder="Opening keynote">
                                @error("sessions.{$index}.title") <p class="form-error">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="form-label">Description</label>
                                <input type="text" name="sessions[{{ $index }}][description]" value="{{ $session['description'] }}"
                                    class="form-input" maxlength="1000">
                            </div>

                            <div>
                                <label class="form-label">Starts at</label>
                                <input type="time" name="sessions[{{ $index }}][starts_at]" value="{{ $session['starts_at'] }}"
                                    class="form-input" required>
                                @error("sessions.{$index}.starts_at") <p class="form-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="form-label">Ends at</label>
                                <input type="time" name="sessions[{{ $index }}][ends_at]" value="{{ $session['ends_at'] }}"
                                    class="form-input" required>
                                @error("sessions.{$index}.ends_at") <p class="form-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="form-label">Price</label>
                                <input type="number" name="sessions[{{ $index }}][price]" step="0.01" min="0"
                                    value="{{ number_format(($session['price_cents'] ?? 0) / 100, 2, '.', '') }}"
                                    class="form-input" placeholder="0.00">
                                <p class="form-hint">Leave at 0 to use the event price.</p>
                            </div>

                            <div>
                                <label class="form-label">Capacity</label>
                                <input type="number" name="sessions[{{ $index }}][capacity]" min="1"
                                    value="{{ $session['capacity'] ?? '' }}" class="form-input" placeholder="Unlimited">
                            </div>
                        </div>
                    </div>
                @empty
                    <p data-session-empty class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted">
                        No sessions yet. Add one to give customers time slots to book.
                    </p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Tickets & publishing --}}
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tickets &amp; publishing</h2>
                <p class="mt-0.5 text-xs text-muted">Price, capacity and who can see the event</p>
            </div>
        </div>
        <div class="card-body space-y-5">
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label for="price" class="form-label">Ticket price</label>
                    <input type="number" name="price" id="price" step="0.01" min="0"
                        value="{{ old('price', number_format(($event->price_cents ?? 0) / 100, 2, '.', '')) }}"
                        class="form-input @error('price') is-invalid @enderror" placeholder="0.00">
                    <p class="form-hint">0 means free.</p>
                    <x-field-error name="price" />
                </div>

                <div>
                    <label for="currency" class="form-label">Currency</label>
                    <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required>
                        @foreach (['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'NZD', 'CHF', 'SGD', 'HKD', 'INR', 'ZAR'] as $code)
                            <option value="{{ $code }}" @selected(old('currency', $event->currency ?? 'USD') === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="currency" />
                </div>

                <div>
                    <label for="capacity" class="form-label">Total capacity</label>
                    <input type="number" name="capacity" id="capacity" min="1"
                        value="{{ old('capacity', $event->capacity) }}" class="form-input @error('capacity') is-invalid @enderror"
                        placeholder="Unlimited">
                    <x-field-error name="capacity" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="max_per_order" class="form-label">Maximum tickets per order</label>
                    <input type="number" name="max_per_order" id="max_per_order" min="1" max="100"
                        value="{{ old('max_per_order', $event->max_per_order ?? 10) }}"
                        class="form-input @error('max_per_order') is-invalid @enderror">
                    <x-field-error name="max_per_order" />
                </div>

                <div>
                    <label for="timezone" class="form-label">Time zone</label>
                    <input type="text" name="timezone" id="timezone" value="{{ old('timezone', $event->timezone ?? 'UTC') }}"
                        class="form-input @error('timezone') is-invalid @enderror" placeholder="Europe/London">
                    <x-field-error name="timezone" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="booking_opens_at" class="form-label">Bookings open</label>
                    <input type="datetime-local" name="booking_opens_at" id="booking_opens_at"
                        value="{{ old('booking_opens_at', $event->booking_opens_at?->format('Y-m-d\TH:i')) }}"
                        class="form-input @error('booking_opens_at') is-invalid @enderror">
                    <x-field-error name="booking_opens_at" />
                </div>

                <div>
                    <label for="booking_closes_at" class="form-label">Bookings close</label>
                    <input type="datetime-local" name="booking_closes_at" id="booking_closes_at"
                        value="{{ old('booking_closes_at', $event->booking_closes_at?->format('Y-m-d\TH:i')) }}"
                        class="form-input @error('booking_closes_at') is-invalid @enderror">
                    <x-field-error name="booking_closes_at" />
                </div>
            </div>

            <div>
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
                    <option value="draft" @selected(old('status', $event->status?->value ?? 'draft') === 'draft')>
                        Draft — only your team can see it
                    </option>
                    <option value="published" @selected(old('status', $event->status?->value) === 'published')>
                        Published — customers can see and book it
                    </option>
                </select>
                <x-field-error name="status" />
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $cancelUrl }}" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check-circle" /> {{ $submitLabel }}
        </button>
    </div>
</form>

@push('scripts')
    <script>
        (function () {
            const select = document.querySelector('[data-recurrence-select]');
            const panels = document.querySelectorAll('[data-recurrence-panel]');
            const sessionList = document.querySelector('[data-session-list]');
            const addButton = document.querySelector('[data-add-session]');
            const intervalInput = document.querySelector('[data-recurrence-interval]');
            const intervalUnits = document.querySelectorAll('[data-interval-unit]');
            const intervalHint = document.querySelector('[data-interval-hint]');

            const rules = {
                none: { unit: '—', hint: 'This event runs on a single date.', recurring: false },
                weekly: { unit: 'week(s)', hint: 'Use 1 for every week and 2 for every other week (biweekly).', recurring: true },
                monthly: { unit: 'month(s)', hint: 'The event runs on the same day of the month each time.', recurring: true },
                custom: { unit: 'day(s)', hint: 'The event repeats every set number of days.', recurring: true },
            };

            function syncPanels() {
                const type = select ? select.value : 'none';
                const rule = rules[type] || rules.none;

                panels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.dataset.recurrencePanel !== type);
                });

                intervalUnits.forEach((unit) => {
                    unit.textContent = rule.unit;
                });

                if (intervalHint) {
                    intervalHint.textContent = rule.hint;
                }

                // Only submit the fields that belong to the selected rule.
                if (intervalInput) {
                    intervalInput.disabled = !rule.recurring;
                    if (!rule.recurring) {
                        intervalInput.value = '';
                    }
                }

                const countInput = document.getElementById('recurrence_count');
                const endInput = document.getElementById('recurrence_end_date');

                if (countInput) {
                    countInput.disabled = !rule.recurring;
                }

                if (endInput) {
                    endInput.disabled = !rule.recurring;
                }

                document.querySelectorAll('[name="recurrence_days[]"]').forEach((box) => {
                    box.disabled = type !== 'weekly';
                });
            }

            if (select) {
                select.addEventListener('change', syncPanels);
                syncPanels();
            }

            if (!sessionList || !addButton) {
                return;
            }

            const empty = sessionList.querySelector('[data-session-empty]');

            function renumber() {
                sessionList.querySelectorAll('[data-session-row]').forEach((row, index) => {
                    row.querySelectorAll('input, textarea').forEach((field) => {
                        field.name = field.name.replace(/sessions\[\d*\]/, 'sessions[' + index + ']');
                    });
                    const label = row.querySelector('p');
                    if (label) {
                        label.textContent = 'Session ' + (index + 1);
                    }
                });
            }

            addButton.addEventListener('click', function () {
                const index = sessionList.querySelectorAll('[data-session-row]').length;

                const row = document.createElement('div');
                row.setAttribute('data-session-row', '');
                row.className = 'rounded-xl border border-line bg-canvas/50 p-4';
                row.innerHTML = `
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Session ${index + 1}</p>
                        <button type="button" class="btn btn-ghost btn-sm text-rose-600" data-remove-session>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="form-label">Title <span class="text-rose-600">*</span></label>
                            <input type="text" name="sessions[${index}][title]" class="form-input" required maxlength="255" placeholder="Session title">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label">Description</label>
                            <input type="text" name="sessions[${index}][description]" class="form-input" maxlength="1000">
                        </div>
                        <div>
                            <label class="form-label">Starts at</label>
                            <input type="time" name="sessions[${index}][starts_at]" class="form-input" required value="09:00">
                        </div>
                        <div>
                            <label class="form-label">Ends at</label>
                            <input type="time" name="sessions[${index}][ends_at]" class="form-input" required value="10:00">
                        </div>
                        <div>
                            <label class="form-label">Price</label>
                            <input type="number" name="sessions[${index}][price]" step="0.01" min="0" class="form-input" placeholder="0.00">
                        </div>
                        <div>
                            <label class="form-label">Capacity</label>
                            <input type="number" name="sessions[${index}][capacity]" min="1" class="form-input" placeholder="Unlimited">
                        </div>
                    </div>`;

                sessionList.appendChild(row);

                if (empty) {
                    empty.remove();
                }

                renumber();
            });

            sessionList.addEventListener('click', function (event) {
                const button = event.target.closest('[data-remove-session]');
                if (!button) {
                    return;
                }

                const row = button.closest('[data-session-row]');
                if (row) {
                    row.remove();
                }

                if (!sessionList.querySelector('[data-session-row]')) {
                    const placeholder = document.createElement('p');
                    placeholder.setAttribute('data-session-empty', '');
                    placeholder.className = 'rounded-xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted';
                    placeholder.textContent = 'No sessions yet. Add one to give customers time slots to book.';
                    sessionList.appendChild(placeholder);
                }

                renumber();
            });
        })();
    </script>
@endpush
