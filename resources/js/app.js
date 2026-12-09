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

    // Mode Table : le maître est forcément humain, on décoche le maître automatique (et inversement).
    const table = form.querySelector('[data-table-mode]');

    // Maître du jeu automatique : pas de choix du maître, et les rôles joués à la voix sont grisés (remis à 0).
    const auto = form.querySelector('[data-auto-master]');
    const applyAuto = () => {
        const on = auto.checked;
        const master = form.querySelector('[data-master-field]');
        master.hidden = on;
        master.querySelector('select').disabled = on;
        form.querySelector('[data-creator-plays]').hidden = !on;
        form.querySelectorAll('[data-role-row][data-manual]').forEach((row) => {
            row.dataset.disabled = String(on);
            row.querySelectorAll('input, button').forEach((el) => {
                el.disabled = on;
            });
            if (on) {
                row.querySelector('[data-role-count]').value = 0;
            }
        });
        refresh();
    };
    auto?.addEventListener('change', () => {
        if (auto.checked && table) {
            table.checked = false;
        }
        applyAuto();
    });
    table?.addEventListener('change', () => {
        if (table.checked && auto?.checked) {
            auto.checked = false;
            applyAuto();
        }
    });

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
    if (auto) {
        applyAuto();
    }
}

// Liste des parties : nouvelles parties, places prises et états apparaissent sans recharger la page.
const gameList = document.querySelector('[data-live-list]');
if (gameList) {
    let loading = false;
    const refreshList = async () => {
        if (document.visibilityState !== 'visible' || loading) {
            return;
        }
        loading = true;
        try {
            const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            // Redirigé : la session a expiré, on recharge pour arriver sur la page de connexion.
            if (response.redirected || response.status === 401) {
                window.location.reload();

                return;
            }
            if (!response.ok) {
                return;
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = page.querySelector('[data-live-list]');
            if (fresh && fresh.innerHTML !== gameList.innerHTML) {
                // Le lien qui avait le focus le garde (navigation au clavier).
                const focused = gameList.contains(document.activeElement) ? document.activeElement.getAttribute('href') : null;
                gameList.innerHTML = fresh.innerHTML;
                if (focused) {
                    gameList.querySelector(`a[href="${focused}"]`)?.focus({ preventScroll: true });
                }
            }
        } catch (error) {
            // Réseau coupé : on réessaiera au prochain tour.
        } finally {
            loading = false;
        }
    };
    setInterval(refreshList, 4000);
    document.addEventListener('visibilitychange', refreshList);
}

// Écran de partie : se met à jour tout seul, mais seulement quand son contenu change
// (pas de rechargement de page : une sélection en cours n'est pas perdue).
const live = document.querySelector('[data-live]');
if (live) {
    // Un formulaire que le joueur a commencé à remplir est conservé lors d'une mise à jour.
    // (les maisons de la carte sont liées au formulaire de la légende par l'attribut form).
    live.addEventListener('change', (event) => {
        const form = event.target.form ?? event.target.closest('form[data-form]');
        if (form?.dataset.form) {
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
            // form.elements inclut les cases liées par l'attribut form (les maisons de la carte).
            const checked = [...box.form.elements].filter((el) => el.type === 'checkbox' && el.dataset.max && el.checked);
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

    // Maître du jeu : rôles et infos secrètes masqués par défaut. Ce qui est affiché est gardé
    // sur cet appareil (et réappliqué après chaque mise à jour de l'écran).
    const revealKey = `loupgarou-reveal:${window.location.pathname}`;
    const revealed = new Set();
    try {
        JSON.parse(window.sessionStorage.getItem(revealKey) ?? '[]').forEach((id) => revealed.add(id));
    } catch (error) {
        // Stockage indisponible : l'état ne sera simplement pas conservé.
    }

    const label = (button, on) => {
        button.textContent = on ? button.dataset.hide : button.dataset.show;
        button.setAttribute('aria-pressed', String(on));
    };

    // Mode Table : le maître voit les rôles seulement tant qu'il maintient le bouton appuyé.
    const peeking = new Set();

    const applyReveal = () => {
        const targets = [...live.querySelectorAll('[data-reveal]')];
        targets.forEach((el) => {
            el.dataset.revealed = String(revealed.has(el.dataset.reveal) || peeking.has(el.dataset.reveal));
        });
        live.querySelectorAll('[data-reveal-toggle]').forEach((button) => label(button, revealed.has(button.dataset.revealToggle)));
        live.querySelectorAll('[data-reveal-all]').forEach((button) => {
            label(button, targets.length > 0 && targets.every((el) => revealed.has(el.dataset.reveal)));
        });
    };

    const startPeek = (button) => {
        const id = button.dataset.revealPeek;
        const ids = id === 'all' ? [...button.closest('section').querySelectorAll('[data-reveal]')].map((el) => el.dataset.reveal) : [id];
        ids.forEach((one) => peeking.add(one));
        button.setAttribute('aria-pressed', 'true');
        applyReveal();
    };
    const stopPeek = () => {
        if (peeking.size === 0) {
            return;
        }
        peeking.clear();
        live.querySelectorAll('[data-reveal-peek]').forEach((button) => button.setAttribute('aria-pressed', 'false'));
        applyReveal();
    };
    live.addEventListener('pointerdown', (event) => {
        const button = event.target.closest('[data-reveal-peek]');
        if (button) {
            event.preventDefault();
            startPeek(button);
        }
    });
    live.addEventListener('keydown', (event) => {
        const button = event.target.closest?.('[data-reveal-peek]');
        if (button && (event.key === ' ' || event.key === 'Enter')) {
            event.preventDefault();
            startPeek(button);
        }
    });
    live.addEventListener('contextmenu', (event) => {
        if (event.target.closest('[data-reveal-peek]')) {
            event.preventDefault();
        }
    });
    ['pointerup', 'pointercancel', 'keyup', 'blur'].forEach((type) => window.addEventListener(type, stopPeek));
    document.addEventListener('visibilitychange', stopPeek);

    live.addEventListener('click', (event) => {
        const one = event.target.closest('[data-reveal-toggle]');
        const all = event.target.closest('[data-reveal-all]');
        if (!one && !all) {
            return;
        }

        if (one) {
            const id = one.dataset.revealToggle;
            revealed.has(id) ? revealed.delete(id) : revealed.add(id);
        } else {
            const ids = [...live.querySelectorAll('[data-reveal]')].map((el) => el.dataset.reveal);
            const everyShown = ids.every((id) => revealed.has(id));
            ids.forEach((id) => (everyShown ? revealed.delete(id) : revealed.add(id)));
        }

        try {
            window.sessionStorage.setItem(revealKey, JSON.stringify([...revealed]));
        } catch (error) {
            // Sans stockage, l'affichage reste valable jusqu'au prochain rechargement.
        }
        applyReveal();
    });
    applyReveal();

    // Vibre si l'appareil le permet (téléphone) ; sans effet sur un PC.
    // Le navigateur refuse de vibrer tant que la personne n'a pas touché la page au moins une fois.
    const buzz = (pattern) => {
        if (navigator.userActivation && !navigator.userActivation.hasBeenActive) {
            return;
        }
        try {
            navigator.vibrate?.(pattern);
        } catch (error) {
            // Vibration refusée par le navigateur : tant pis.
        }
    };

    // ----- Sections repliables : leur état ouvert / fermé survit aux mises à jour de l'écran -----
    const openDetails = new Map();
    live.addEventListener(
        'toggle',
        (event) => {
            if (event.target.dataset?.keep) {
                openDetails.set(event.target.dataset.keep, event.target.open);
            }
        },
        true,
    );
    const restoreDetails = () => {
        live.querySelectorAll('details[data-keep]').forEach((details) => {
            if (openDetails.has(details.dataset.keep)) {
                details.open = openDetails.get(details.dataset.keep);
            }
        });
    };

    // ----- Minuteur du débat / du vote : décompte calé sur l'horloge du serveur -----
    let clockOffset = 0;
    const syncClock = (serverSeconds) => {
        const value = Number(serverSeconds);
        if (value) {
            clockOffset = value * 1000 - Date.now();
        }
    };
    syncClock(live.dataset.now);

    const runningTimers = new Set();
    const tickTimers = () => {
        live.querySelectorAll('[data-timer]').forEach((timer) => {
            const key = timer.dataset.endsAt;
            const total = Number(timer.dataset.total) || 1;
            const left = Math.max(0, Math.ceil((Number(key) * 1000 - (Date.now() + clockOffset)) / 1000));

            timer.querySelector('[data-timer-text]').textContent =
                left > 0 ? `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}` : 'Temps écoulé !';
            const bar = timer.querySelector('[data-timer-bar]');
            if (bar) {
                bar.style.width = `${(left / total) * 100}%`;
            }
            timer.dataset.urgent = String(left > 0 && left <= 10);
            timer.dataset.done = String(left === 0);

            // On ne prévient qu'à la fin d'un décompte qu'on a vu tourner (pas en ouvrant la page après coup).
            if (left > 0) {
                runningTimers.add(key);
            } else if (runningTimers.delete(key)) {
                buzz([300, 120, 300]);
            }
        });
    };
    setInterval(tickTimers, 1000);

    // ----- Carte cachée : visible seulement tant qu'on la maintient appuyée -----
    let holding = false;
    const applyHold = () => {
        live.querySelectorAll('[data-hold]').forEach((element) => element.toggleAttribute('data-holding', holding));
    };
    const setHolding = (on) => {
        if (holding !== on) {
            holding = on;
            applyHold();
        }
    };
    live.addEventListener('pointerdown', (event) => {
        if (event.target.closest('[data-hold-trigger]')) {
            setHolding(true);
        }
    });
    live.addEventListener('pointerout', (event) => {
        const trigger = event.target.closest('[data-hold-trigger]');
        if (trigger && !trigger.contains(event.relatedTarget)) {
            setHolding(false);
        }
    });
    ['pointerup', 'pointercancel', 'blur'].forEach((type) => window.addEventListener(type, () => setHolding(false)));
    document.addEventListener('visibilitychange', () => setHolding(false));
    live.addEventListener('contextmenu', (event) => {
        if (event.target.closest('[data-hold-trigger]')) {
            event.preventDefault();
        }
    });
    live.addEventListener('keydown', (event) => {
        if ((event.key === ' ' || event.key === 'Enter') && event.target.matches('[data-hold-trigger]')) {
            event.preventDefault();
            setHolding(true);
        }
    });
    live.addEventListener('keyup', (event) => {
        if (event.target.matches('[data-hold-trigger]')) {
            setHolding(false);
        }
    });

    // ----- Notes de suspicion : privées, gardées sur cet appareil -----
    const notesKey = `loupgarou-notes:${live.dataset.game}`;
    // L : loup, I : innocent, ? : doute.
    const noteCycle = ['', 'L', 'I', '?'];
    const pencil = '<svg class="icon size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1-4.5L16 4.5l3.5 3.5L8.5 19z"/><path d="M14 7l3.5 3.5"/></svg>';
    let notes = {};
    try {
        notes = JSON.parse(window.localStorage.getItem(notesKey) ?? '{}') ?? {};
    } catch (error) {
        notes = {};
    }
    const applyNotes = () => {
        live.querySelectorAll('[data-note-for]').forEach((button) => {
            const note = notes[button.dataset.noteFor] ?? '';
            if (note) {
                button.textContent = note;
            } else {
                button.innerHTML = pencil;
            }
            button.dataset.empty = String(!note);
            button.dataset.note = note;
        });
        live.querySelectorAll('[data-note-show]').forEach((badge) => {
            const note = notes[badge.dataset.noteShow] ?? '';
            badge.textContent = note;
            badge.hidden = !note;
        });
    };
    live.addEventListener('click', (event) => {
        const button = event.target.closest('[data-note-for]');
        if (!button) {
            return;
        }
        const id = button.dataset.noteFor;
        const next = noteCycle[(noteCycle.indexOf(notes[id] ?? '') + 1) % noteCycle.length];
        if (next) {
            notes[id] = next;
        } else {
            delete notes[id];
        }
        try {
            window.localStorage.setItem(notesKey, JSON.stringify(notes));
        } catch (error) {
            // Sans stockage, les notes durent jusqu'au rechargement de la page.
        }
        applyNotes();
    });

    // ----- « À toi de jouer » : titre de l'onglet + vibration (une seule fois par action) -----
    const baseTitle = document.title;
    const attentionKey = `loupgarou-attention:${live.dataset.game}`;
    const checkAttention = () => {
        const marker = live.querySelector('[data-attention]');
        if (!marker) {
            document.title = baseTitle;

            return;
        }
        document.title = `🔔 À toi de jouer · ${baseTitle}`;

        let last = null;
        try {
            last = window.sessionStorage.getItem(attentionKey);
            window.sessionStorage.setItem(attentionKey, marker.dataset.attention);
        } catch (error) {
            // Sans stockage, on peut vibrer une fois de plus après un rechargement.
        }
        // La nuit, pas de vibration : le bruit trahirait qui se réveille.
        if (last !== marker.dataset.attention && marker.dataset.attentionNight !== '1') {
            buzz([200, 100, 200]);
        }
    };

    // ----- Écran allumé pendant la partie (Wake Lock) -----
    let wakeLock = null;
    let wakeRequest = null;
    const keepAwake = async () => {
        if (!('wakeLock' in navigator)) {
            return;
        }
        const wanted = Boolean(live.querySelector('[data-wake]')) && document.visibilityState === 'visible';
        if (wanted && !wakeLock && !wakeRequest) {
            try {
                wakeRequest = navigator.wakeLock.request('screen');
                wakeLock = await wakeRequest;
                wakeLock.addEventListener('release', () => {
                    wakeLock = null;
                });
            } catch (error) {
                wakeLock = null;
            } finally {
                wakeRequest = null;
            }
        } else if (!wanted && wakeLock) {
            wakeLock.release();
            wakeLock = null;
        }
    };
    document.addEventListener('visibilitychange', keepAwake);

    // ----- Lucioles (maître automatique) -----
    // La nuit, tous les vivants cliquent des points qui apparaissent au hasard (où et quand) :
    // de l'extérieur, celui qui joue son rôle ne se distingue pas de ceux qui dorment.
    const fireflyKey = (zone) => `loupgarou-fireflies:${zone.dataset.fireflies}`;
    const fireflyScore = (zone) => {
        try {
            return Number(sessionStorage.getItem(fireflyKey(zone))) || 0;
        } catch (error) {
            return 0;
        }
    };
    const showFireflyScore = () => {
        const zone = live.querySelector('[data-fireflies]');
        const score = zone?.querySelector('[data-firefly-score]');
        if (score) {
            score.textContent = String(fireflyScore(zone));
        }
    };
    const spawnFirefly = () => {
        const zone = live.querySelector('[data-fireflies]');
        const area = zone?.matches('[data-firefly-area]') ? zone : zone?.querySelector('[data-firefly-area]');
        if (area && document.visibilityState === 'visible') {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'firefly';
            dot.setAttribute('aria-label', 'Luciole');
            dot.style.left = `${5 + Math.random() * 90}%`;
            dot.style.top = `${8 + Math.random() * 84}%`;
            dot.addEventListener('click', () => {
                try {
                    sessionStorage.setItem(fireflyKey(zone), String(fireflyScore(zone) + 1));
                } catch (error) {
                    // Sans stockage, le score repart de zéro : ce n'est qu'un passe-temps.
                }
                dot.remove();
                showFireflyScore();
            });
            area.append(dot);
            window.setTimeout(() => dot.remove(), 1200 + Math.random() * 1200);
        }
        window.setTimeout(spawnFirefly, 500 + Math.random() * 1800);
    };
    spawnFirefly();

    // ----- Désigner un joueur sur la carte -----
    // La consigne de la légende résume le choix ; au clavier, le numéro de la maison puis Entrée.
    const showChoice = () => {
        const form = live.querySelector('[data-pick-form]');
        const choice = form?.querySelector('[data-choice]');
        if (!choice) {
            return;
        }
        const picked = [...form.elements].filter((el) => el.matches('[data-seat-input]') && el.checked);
        choice.dataset.filled = String(picked.length > 0);
        choice.querySelector('[data-choice-text]').textContent = picked.length
            ? picked.map((el) => el.dataset.label).join(', ').replace(/, ([^,]*)$/, ' et $1')
            : choice.dataset.emptyText;
    };
    live.addEventListener('change', (event) => {
        if (event.target.matches('[data-seat-input]')) {
            showChoice();
        }
    });
    let typed = '';
    let typedTimer = null;
    document.addEventListener('keydown', (event) => {
        if (event.ctrlKey || event.metaKey || event.altKey || event.target.closest('input:not([data-seat-input]), select, textarea')) {
            return;
        }
        const form = live.querySelector('[data-pick-form]');
        if (!form) {
            return;
        }
        if (/^[0-9]$/.test(event.key)) {
            typed = (typed + event.key).slice(-2);
            window.clearTimeout(typedTimer);
            typedTimer = window.setTimeout(() => {
                typed = '';
            }, 700);
            // « 1 » puis « 2 » vise la maison 12 si elle existe, sinon la 2.
            const house = live.querySelector(`[data-seat-number="${Number(typed)}"]`) ?? live.querySelector(`[data-seat-number="${Number(event.key)}"]`);
            const input = house?.querySelector('[data-seat-input]');
            if (input) {
                input.checked = input.type === 'checkbox' ? !input.checked : true;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                input.focus({ preventScroll: true });
            }
        } else if (event.key === 'Enter' && event.target.matches('[data-seat-input], body')) {
            event.preventDefault();
            form.requestSubmit(form.querySelector('[data-choice-submit]'));
        }
    });

    // ----- La nuit tombe / le jour se lève : la carte change de lumière en douceur -----
    let lastPhase = null;
    const animatePhase = () => {
        const map = live.querySelector('.map');
        if (!map) {
            return;
        }
        const phase = map.dataset.phase;
        if (lastPhase && lastPhase !== phase) {
            map.dataset.phase = lastPhase;
            if (phase === 'night') {
                map.toggleAttribute('data-nightfall', true);
            }
            window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
                map.dataset.phase = phase;
            }));
        }
        lastPhase = phase;
    };

    // Tout ce qui doit être réappliqué après chaque mise à jour de l'écran.
    const afterRender = () => {
        animatePhase();
        showChoice();
        showFireflyScore();
        applyReveal();
        applyHold();
        applyNotes();
        restoreDetails();
        tickTimers();
        checkAttention();
        keepAwake();
    };
    afterRender();

    let polling = false;
    const poll = async () => {
        // Une seule requête à la fois : une réponse en retard ne doit pas réafficher un ancien écran.
        if (document.visibilityState !== 'visible' || polling) {
            return;
        }
        polling = true;
        try {
            const response = await fetch(live.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.status === 401 || response.status === 419) {
                window.location.reload();

                return;
            }
            // La partie a été supprimée : retour à la liste.
            if (response.status === 404) {
                window.location.href = live.dataset.indexUrl;

                return;
            }
            if (!response.ok) {
                return;
            }
            const { hash, html, now } = await response.json();
            syncClock(now);
            if (hash !== live.dataset.hash) {
                const hadNextGame = Boolean(live.querySelector('[data-next-game]'));
                const saved = snapshot();
                live.innerHTML = html;
                live.dataset.hash = hash;
                restore(saved);
                afterRender();

                // La partie vient d'être relancée : tout le monde bascule vers la nouvelle.
                const next = live.querySelector('[data-next-game]');
                if (next && !hadNextGame) {
                    window.location.href = next.dataset.nextGame;
                }
            }
        } catch (error) {
            // Réseau coupé : on réessaiera au prochain tour.
        } finally {
            polling = false;
        }
    };

    setInterval(poll, 3000);
    document.addEventListener('visibilitychange', poll);
}

// Tchat de la partie : un bouton flottant ouvre ou cache le panneau, avec un onglet par salon.
// Il vit hors de l'écran de jeu (remplacé en bloc toutes les 3 secondes) pour ne jamais perdre un message en cours de frappe.
const chat = document.querySelector('[data-chat]');
if (chat) {
    const toggle = chat.querySelector('[data-chat-toggle]');
    const panel = chat.querySelector('[data-chat-panel]');
    const tabs = chat.querySelector('[data-chat-tabs]');
    const log = chat.querySelector('[data-chat-log]');
    const badge = chat.querySelector('[data-chat-badge]');
    const lock = chat.querySelector('[data-chat-lock]');
    const failure = chat.querySelector('[data-chat-error]');
    const form = chat.querySelector('[data-chat-form]');
    const input = form.querySelector('input[name="body"]');
    const channelField = form.querySelector('input[name="channel"]');

    const messages = [];
    const unread = {};
    let channels = [];
    let active = null;
    let lastId = 0;
    let isOpen = false;
    let firstLoad = true;
    let sending = false;
    let polling = false;
    let pollAgain = false;

    // Le navigateur peut refuser le stockage (navigation privée) : le tchat marche sans.
    const memory = {
        read: () => {
            try {
                return window.localStorage.getItem('chat-open');
            } catch (error) {
                return null;
            }
        },
        write: (value) => {
            try {
                window.localStorage.setItem('chat-open', value);
            } catch (error) {
                // Pas de mémoire : le panneau reviendra fermé.
            }
        },
    };

    const countLabel = (n) => (n > 9 ? '9+' : String(n));

    const renderTabs = () => {
        tabs.replaceChildren(...channels.map((channel) => {
            const tab = document.createElement('button');
            tab.type = 'button';
            tab.className = 'chat-tab';
            tab.dataset.channel = channel.key;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-selected', String(channel.key === active));
            if (channel.locked) {
                tab.dataset.locked = '1';
            }
            tab.append(channel.label);
            if (unread[channel.key]) {
                const count = document.createElement('span');
                count.className = 'chat-count';
                count.textContent = countLabel(unread[channel.key]);
                tab.append(count);
            }

            return tab;
        }));
    };

    const renderBadge = () => {
        const total = Object.values(unread).reduce((sum, n) => sum + n, 0);
        // Panneau ouvert, ce sont les onglets qui portent les compteurs.
        badge.hidden = isOpen || total === 0;
        badge.textContent = countLabel(total);
    };

    const renderComposer = () => {
        const current = channels.find((channel) => channel.key === active);
        const reason = current?.locked ?? null;
        form.hidden = !current || Boolean(reason);
        lock.hidden = !reason;
        lock.querySelector('span').textContent = reason ?? '';
        channelField.value = active ?? '';
    };

    const renderLog = (stick) => {
        const nearBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 48;
        const items = messages.filter((message) => message.channel === active).map((message) => {
            const item = document.createElement('li');
            item.className = 'chat-msg';
            item.dataset.mine = message.mine ? '1' : '0';

            const meta = document.createElement('p');
            meta.className = 'chat-meta';
            const author = document.createElement('b');
            author.textContent = message.mine ? 'Toi' : message.author;
            const time = document.createElement('time');
            time.textContent = new Date(message.at * 1000).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
            meta.append(author, time);

            // textContent : un message n'est jamais interprété comme du HTML.
            const body = document.createElement('p');
            body.className = 'chat-body';
            body.textContent = message.body;
            item.append(meta, body);

            return item;
        });

        if (items.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'text-center text-sm text-label';
            empty.textContent = 'Aucun message pour l\'instant.';
            items.push(empty);
        }
        log.replaceChildren(...items);
        if (stick || nearBottom) {
            log.scrollTop = log.scrollHeight;
        }
    };

    const select = (key) => {
        active = key;
        unread[key] = 0;
        renderTabs();
        renderComposer();
        renderBadge();
        renderLog(true);
    };

    const apply = (data) => {
        if (!data.enabled) {
            chat.hidden = true;

            return;
        }
        chat.hidden = false;
        channels = data.channels;

        // Le salon affiché a disparu (les amoureux, la nuit) : retour au village.
        let redraw = false;
        if (!channels.some((channel) => channel.key === active)) {
            active = channels[0]?.key ?? null;
            redraw = true;
        }

        data.messages.forEach((message) => {
            if (message.id <= lastId) {
                return;
            }
            lastId = message.id;
            messages.push(message);
            if (message.channel === active) {
                redraw = true;
            }
            // L'historique chargé à l'arrivée n'est pas « non lu ».
            if (!firstLoad && !message.mine && !(isOpen && message.channel === active)) {
                unread[message.channel] = (unread[message.channel] ?? 0) + 1;
            }
        });
        if (messages.length > 400) {
            messages.splice(0, messages.length - 400);
        }
        firstLoad = false;

        renderTabs();
        renderComposer();
        renderBadge();
        if (redraw) {
            renderLog(false);
        }
    };

    const poll = async () => {
        if (document.visibilityState !== 'visible') {
            return;
        }
        // Une seule requête à la fois ; un envoi pendant ce temps en demande une autre juste après.
        if (polling) {
            pollAgain = true;

            return;
        }
        polling = true;
        try {
            const response = await fetch(`${chat.dataset.url}?after=${lastId}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.status === 404) {
                chat.hidden = true;

                return;
            }
            if (response.ok) {
                apply(await response.json());
            }
        } catch (error) {
            // Réseau coupé : on réessaiera au prochain tour.
        } finally {
            polling = false;
            if (pollAgain) {
                pollAgain = false;
                poll();
            }
        }
    };

    const setOpen = (value) => {
        isOpen = value;
        panel.hidden = !value;
        toggle.setAttribute('aria-expanded', String(value));
        memory.write(value ? '1' : '0');
        if (value && active) {
            select(active);
            poll();
        } else {
            renderBadge();
        }
    };

    toggle.addEventListener('click', () => setOpen(!isOpen));
    chat.querySelector('[data-chat-close]').addEventListener('click', () => {
        setOpen(false);
        toggle.focus();
    });
    chat.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) {
            setOpen(false);
            toggle.focus();
        }
    });
    tabs.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-channel]');
        if (tab) {
            select(tab.dataset.channel);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || input.value.trim() === '') {
            return;
        }
        sending = true;
        failure.hidden = true;
        try {
            const response = await fetch(chat.dataset.postUrl, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (response.status === 419) {
                window.location.reload();

                return;
            }
            if (response.ok) {
                input.value = '';
            } else {
                const data = await response.json().catch(() => ({}));
                failure.textContent = response.status === 429 ? 'Doucement : trop de messages à la suite.' : (data.message ?? 'Message non envoyé.');
                failure.hidden = false;
            }
        } catch (error) {
            failure.textContent = 'Message non envoyé : réseau indisponible.';
            failure.hidden = false;
        } finally {
            sending = false;
        }
        poll();
    });

    // Plus rapide quand le panneau est ouvert ; le bouton garde son compteur à jour même fermé.
    const loop = async () => {
        await poll();
        setTimeout(loop, isOpen ? 2000 : 5000);
    };
    document.addEventListener('visibilitychange', poll);
    if (memory.read() === '1') {
        setOpen(true);
    }
    loop();
}
