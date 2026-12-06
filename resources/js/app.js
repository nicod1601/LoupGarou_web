// Aperçu de l'avatar choisi à l'inscription.
document.querySelectorAll('[data-avatar-input]').forEach((input) => {
    const preview = document.querySelector('[data-avatar-preview]');
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (file && preview) {
            preview.src = URL.createObjectURL(file);
        }
    });
});

// Création de partie : compteur "rôles attribués / places".
const form = document.querySelector('[data-game-form]');
if (form) {
    const places = form.querySelector('[data-max-players]');
    const inputs = [...form.querySelectorAll('[data-role-count]')];
    const total = form.querySelector('[data-role-total]');
    const max = form.querySelector('[data-role-max]');
    const box = form.querySelector('[data-role-box]');

    const refresh = () => {
        inputs.forEach((input) => {
            const row = input.closest('[data-role-row]');
            if (row) {
                row.dataset.active = String((parseInt(input.value, 10) || 0) > 0);
            }
        });
        const sum = inputs.reduce((n, i) => n + (parseInt(i.value, 10) || 0), 0);
        const wanted = parseInt(places.value, 10) || 0;
        total.textContent = sum;
        max.textContent = wanted;
        box.dataset.ok = String(sum === wanted);
    };

    [places, ...inputs].forEach((el) => el.addEventListener('input', refresh));

    // Boutons + / − : respectent min, max et le pas de chaque rôle (3 frères, 2 sœurs).
    form.querySelectorAll('[data-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('[data-role-count]');
            const step = parseInt(button.dataset.step, 10);
            const min = parseInt(input.min, 10) || 0;
            const max = parseInt(input.max, 10) || Infinity;
            const next = (parseInt(input.value, 10) || 0) + step;
            input.value = Math.min(max, Math.max(min, next));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
    refresh();
}

// Écran de partie : se met à jour tout seul, mais seulement quand son contenu change
// (pas de rechargement de page : une sélection en cours n'est pas perdue).
const live = document.querySelector('[data-live]');
if (live) {
    // Un formulaire que le joueur a commencé à remplir est conservé lors d'une mise à jour.
    live.addEventListener('change', (event) => {
        const form = event.target.closest('form[data-form]');
        if (form) {
            form.dataset.dirty = '1';
        }
    });
    live.addEventListener('submit', (event) => {
        if (event.target.dataset) {
            delete event.target.dataset.dirty;
        }
    });

    // Cupidon / joueur de flûte : pas plus de cases cochées que permis.
    live.addEventListener('change', (event) => {
        const box = event.target;
        const max = parseInt(box.dataset?.max, 10);
        if (box.type === 'checkbox' && max) {
            const checked = box.form.querySelectorAll(`input[type=checkbox][data-max]:checked`);
            if (checked.length > max) {
                box.checked = false;
            }
        }
    });

    const snapshot = () => {
        const saved = {};
        live.querySelectorAll('form[data-dirty]').forEach((form) => {
            saved[form.dataset.form] = [...form.elements]
                .filter((el) => el.name && (el.type === 'checkbox' || el.type === 'radio' ? el.checked : true))
                .map((el) => [el.name, el.value]);
        });

        return saved;
    };

    const restore = (saved) => {
        Object.entries(saved).forEach(([id, fields]) => {
            const form = live.querySelector(`form[data-form="${id}"]`);
            if (!form) {
                return;
            }
            form.dataset.dirty = '1';
            const names = new Set(fields.map(([name]) => name));
            [...form.elements].forEach((el) => {
                if (!names.has(el.name)) {
                    return;
                }
                if (el.type === 'checkbox' || el.type === 'radio') {
                    el.checked = fields.some(([name, value]) => name === el.name && value === el.value);
                } else {
                    el.value = fields.find(([name]) => name === el.name)[1];
                }
            });
        });
    };

    const poll = async () => {
        if (document.visibilityState !== 'visible') {
            return;
        }
        try {
            const response = await fetch(live.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.status === 401 || response.status === 419) {
                window.location.reload();

                return;
            }
            if (!response.ok) {
                return;
            }
            const { hash, html } = await response.json();
            if (hash !== live.dataset.hash) {
                const saved = snapshot();
                live.innerHTML = html;
                live.dataset.hash = hash;
                restore(saved);
            }
        } catch (error) {
            // Réseau coupé : on réessaiera au prochain tour.
        }
    };

    setInterval(poll, 3000);
    document.addEventListener('visibilitychange', poll);
}
