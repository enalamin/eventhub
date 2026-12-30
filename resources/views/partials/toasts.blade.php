@if (session('status') || session('error'))
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:right-6 sm:left-auto sm:px-0" aria-live="polite">
        @if (session('status'))
            <div class="toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 shadow-pop" role="status">
                <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <x-icon name="check-circle" class="w-4 h-4" stroke-width="2.2" />
                </span>
                <p class="flex-1 text-sm font-medium text-slate-800 pt-0.5">{{ session('status') }}</p>
                <button type="button" class="text-slate-400 hover:text-slate-600 transition" data-toast-close aria-label="Dismiss notification">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-rose-200 bg-white px-4 py-3 shadow-pop" role="alert">
                <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-rose-100 text-rose-600">
                    <x-icon name="alert-circle" class="w-4 h-4" stroke-width="2.2" />
                </span>
                <p class="flex-1 text-sm font-medium text-slate-800 pt-0.5">{{ session('error') }}</p>
                <button type="button" class="text-slate-400 hover:text-slate-600 transition" data-toast-close aria-label="Dismiss notification">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
        @endif
    </div>
@endif
