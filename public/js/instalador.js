(() => {
    'use strict';
    const form = document.querySelector('#setup-form');
    if (!form) return;
    const panels = Array.from(form.querySelectorAll('[data-step]'));
    const steps = Array.from(document.querySelectorAll('.steps li'));
    const previous = document.querySelector('#previous-step');
    const next = document.querySelector('#next-step');
    const install = document.querySelector('#install-button');
    const caption = document.querySelector('#step-caption');
    const status = document.querySelector('#install-status');
    const password = form.elements.namedItem('clave_admin');
    const confirmation = form.elements.namedItem('clave_confirmacion');
    let current = 0;
    let submitting = false;

    const updateReview = () => {
        const value = name => form.elements.namedItem(name).value.trim();
        form.querySelector('[data-review="database"]').textContent =
            `${value('base')} · ${value('host')}:${value('puerto')}`;
        form.querySelector('[data-review="url"]').textContent = value('url') || 'Raíz del sitio (/)';
        form.querySelector('[data-review="admin"]').textContent =
            `${value('nombre')} · ${value('usuario_admin')} · ${value('email')}`;
    };
    const show = (index, focus = true) => {
        current = index;
        panels.forEach((panel, i) => { panel.hidden = i !== current; });
        steps.forEach((step, i) => {
            if (i === current) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
            step.classList.toggle('complete', i < current);
        });
        previous.hidden = current === 0;
        next.hidden = current === panels.length - 1;
        install.hidden = current !== panels.length - 1;
        caption.textContent = `Paso ${current + 1} de ${panels.length}`;
        if (current === panels.length - 1) updateReview();
        if (focus) panels[current].querySelector('h2').focus();
    };
    const validatePasswords = () => {
        const bytes = new TextEncoder().encode(password.value).length;
        password.setCustomValidity(bytes < 12 || bytes > 72
            ? 'La contraseña debe tener entre 12 y 72 bytes.' : '');
        confirmation.setCustomValidity(password.value !== confirmation.value
            ? 'Las contraseñas no coinciden.' : '');
    };
    const validatePanel = index => {
        validatePasswords();
        for (const input of panels[index].querySelectorAll('input')) {
            if (!input.checkValidity()) {
                input.reportValidity();
                return false;
            }
        }
        return true;
    };
    password.addEventListener('input', validatePasswords);
    confirmation.addEventListener('input', validatePasswords);
    form.querySelector('.password-toggle').hidden = false;
    document.querySelector('#show-passwords').addEventListener('change', event => {
        password.type = confirmation.type = event.target.checked ? 'text' : 'password';
    });
    previous.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => {
        if (validatePanel(current)) show(current + 1);
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (submitting) return;
        if (current < panels.length - 1) {
            if (validatePanel(current)) show(current + 1);
            return;
        }
        for (let i = 0; i < panels.length; i++) {
            show(i, false);
            if (!validatePanel(i)) return;
        }
        submitting = true;
        form.setAttribute('aria-busy', 'true');
        previous.disabled = next.disabled = install.disabled = true;
        install.textContent = 'Preparando tu espacio…';
        status.textContent = 'Creando tablas, cuenta y configuración. Espera la respuesta del servidor; no recargues ni vuelvas a enviar.';
        HTMLFormElement.prototype.submit.call(form);
    });
    // Native validation remains available without JavaScript; the wizard validates each visible step.
    form.noValidate = true;
    document.querySelector('#setup-review').hidden = false;
    show(document.querySelector('.error') ? 1 : 0, false);
})();
