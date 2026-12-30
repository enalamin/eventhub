/**
 * EventHub – small progressive enhancement layer.
 * Everything works without JavaScript; this only adds polish.
 */
document.addEventListener('DOMContentLoaded', () => {
    /* ---------------- Mobile sidebar ---------------- */
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const openButtons = document.querySelectorAll('[data-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    const setSidebar = (open) => {
        if (!sidebar || !overlay) return;

        sidebar.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('opacity-0', !open);
        overlay.classList.toggle('pointer-events-none', !open);
        document.documentElement.classList.toggle('overflow-hidden', open);
        openButtons.forEach((button) => button.setAttribute('aria-expanded', String(open)));
    };

    openButtons.forEach((button) => button.addEventListener('click', () => setSidebar(true)));
    closeButtons.forEach((button) => button.addEventListener('click', () => setSidebar(false)));
    overlay?.addEventListener('click', () => setSidebar(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setSidebar(false);
    });

    /* ---------------- Dropdown menus ---------------- */
    const toggles = document.querySelectorAll('[data-dropdown-toggle]');

    const closeAllDropdowns = (except = null) => {
        document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
            if (dropdown === except) return;

            dropdown.querySelector('[data-dropdown-menu]')?.classList.add('hidden');
            dropdown.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
        });
    };

    toggles.forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();

            const dropdown = toggle.closest('[data-dropdown]');
            const menu = dropdown?.querySelector('[data-dropdown-menu]');
            if (!dropdown || !menu) return;

            const willOpen = menu.classList.contains('hidden');
            closeAllDropdowns(dropdown);
            menu.classList.toggle('hidden', !willOpen);
            toggle.setAttribute('aria-expanded', String(willOpen));
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown]')) closeAllDropdowns();
    });

    /* ---------------- Password reveal ---------------- */
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;

            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            button.querySelector('[data-eye-off]')?.classList.toggle('hidden', !reveal);
            button.querySelector('[data-eye]')?.classList.toggle('hidden', reveal);
        });
    });

    /* ---------------- Confirm before submitting ---------------- */
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    /* ---------------- Auto dismiss toasts ---------------- */
    document.querySelectorAll('.toast').forEach((toast) => {
        const dismiss = () => {
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 220);
        };

        toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
        setTimeout(dismiss, 6000);
    });

    /* ---------------- Sign up: organisation picker ---------------- */
    const organisationSelect = document.getElementById('organisation_id');
    const newOrganisationField = document.getElementById('new-organisation-field');
    const newOrganisationInput = document.getElementById('new_organisation');

    if (organisationSelect && newOrganisationField) {
        const syncOrganisationField = () => {
            const isNew = organisationSelect.value === 'new';
            newOrganisationField.classList.toggle('hidden', !isNew);
            if (newOrganisationInput) {
                newOrganisationInput.required = isNew;
                if (!isNew) newOrganisationInput.value = '';
            }
        };

        organisationSelect.addEventListener('change', syncOrganisationField);
        syncOrganisationField();
    }

    /* ---------------- Account type cards (staff creation) ---------------- */
    document.querySelectorAll('[data-role-picker]').forEach((picker) => {
        const select = picker.querySelector('select, input[type="hidden"]');
        const options = picker.querySelectorAll('[data-role-option]');

        if (!select) return;

        const sync = () => {
            options.forEach((option) => {
                const active = option.dataset.roleOption === select.value;
                option.classList.toggle('border-brand-500', active);
                option.classList.toggle('bg-brand-50/60', active);
                option.classList.toggle('ring-2', active);
                option.classList.toggle('ring-brand-500/30', active);
                option.classList.toggle('border-line', !active);
                option.setAttribute('aria-checked', String(active));
                option.querySelector('[data-role-check]')?.classList.toggle('opacity-0', !active);
                option.querySelector('[data-role-check]')?.classList.toggle('scale-75', !active);
            });
        };

        options.forEach((option) => {
            option.addEventListener('click', () => {
                select.value = option.dataset.roleOption;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
            });
        });

        select.addEventListener('change', sync);
        sync();
    });
});
