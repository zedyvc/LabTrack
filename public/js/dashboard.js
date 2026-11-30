/* LabTrack dashboard: show / hide / reorder widgets, saved per user on the server. */
(function () {
    'use strict';

    const dash = document.querySelector('[data-dashboard]');
    if (!dash) return;

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const panel = document.getElementById('customizePanel');
    const status = $('[data-cust-status]', panel);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const saveUrl = dash.getAttribute('data-save-url');
    let state = JSON.parse(dash.getAttribute('data-layout'));

    const widgetEl = key => $(`[data-widget="${key}"]`, dash);
    const itemEl = key => $(`.cust-item[data-key="${key}"]`, panel);
    const zoneOf = key => itemEl(key)?.closest('[data-cust-zone]')?.getAttribute('data-cust-zone');
    const labelOf = key => $('.cust-label', itemEl(key))?.textContent.trim() || 'Widget';

    /* Reflect the state in the page and in the panel (no reload). */
    function apply() {
        state.order.forEach(key => {
            const w = widgetEl(key);
            const item = itemEl(key);
            if (w) { w.parentElement.appendChild(w); w.hidden = state.hidden.includes(key); }
            if (item) {
                item.parentElement.appendChild(item);
                const toggle = $('[data-cust-toggle]', item);
                toggle.checked = !state.hidden.includes(key);
                item.classList.toggle('is-off', !toggle.checked);
            }
        });
        // First/last item in each zone cannot move further.
        $$('[data-cust-zone]', panel).forEach(list => {
            const items = $$('.cust-item', list);
            items.forEach((it, i) => {
                $('[data-cust-move="up"]', it).disabled = i === 0;
                $('[data-cust-move="down"]', it).disabled = i === items.length - 1;
            });
        });
        // A column with no visible widgets disappears and the other takes the full width.
        const visible = zone => $$('[data-zone="' + zone + '"] > [data-widget]', dash).some(w => !w.hidden);
        const mainOn = visible('main');
        const sideOn = visible('side');
        const mainCol = $('[data-zone-col="main"]', dash);
        const sideCol = $('[data-zone-col="side"]', dash);
        if (mainCol && sideCol) {
            mainCol.hidden = !mainOn;
            sideCol.hidden = !sideOn;
            mainCol.className = sideOn ? 'col-lg-8' : 'col-12';
            sideCol.className = mainOn ? 'col-lg-4' : 'col-12';
        }
        const empty = $('[data-dash-empty]', dash);
        if (empty) empty.hidden = state.hidden.length < state.order.length;
        window.dispatchEvent(new Event('resize')); // charts that were hidden re-measure
    }

    let timer = null;
    function save() {
        clearTimeout(timer);
        if (status) status.textContent = 'Saving…';
        timer = setTimeout(() => send(state).then(() => { if (status) status.textContent = 'Saved'; }), 350);
    }
    function send(body) {
        return fetch(saveUrl, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body),
            credentials: 'same-origin',
        }).then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        }).catch(() => {
            if (status) status.textContent = 'Could not save. Check the connection and try again.';
            throw new Error('save failed');
        });
    }

    function setHidden(key, hidden) {
        state.hidden = state.hidden.filter(k => k !== key);
        if (hidden) state.hidden.push(key);
        apply();
        save();
    }

    /* Move a widget one place up/down within its own zone. */
    function move(key, dir) {
        const zone = zoneOf(key);
        const zoneKeys = state.order.filter(k => zoneOf(k) === zone);
        const i = zoneKeys.indexOf(key);
        const j = dir === 'up' ? i - 1 : i + 1;
        if (j < 0 || j >= zoneKeys.length) return;
        const a = state.order.indexOf(key);
        const b = state.order.indexOf(zoneKeys[j]);
        [state.order[a], state.order[b]] = [state.order[b], state.order[a]];
        apply();
        save();
    }

    /* ---- Panel controls ---- */
    panel?.addEventListener('change', e => {
        const toggle = e.target.closest('[data-cust-toggle]');
        if (toggle) setHidden(toggle.closest('.cust-item').getAttribute('data-key'), !toggle.checked);
    });
    panel?.addEventListener('click', e => {
        const btn = e.target.closest('[data-cust-move]');
        if (btn) {
            const key = btn.closest('.cust-item').getAttribute('data-key');
            move(key, btn.getAttribute('data-cust-move'));
            // Keep keyboard focus on the same control after the item moves.
            const again = $(`[data-cust-move="${btn.getAttribute('data-cust-move')}"]`, itemEl(key));
            (again && !again.disabled ? again : $('[data-cust-toggle]', itemEl(key)))?.focus();
        }
        if (e.target.closest('[data-cust-reset]')) {
            if (status) status.textContent = 'Resetting…';
            send({ reset: true }).then(res => {
                state = res.layout;
                apply();
                if (status) status.textContent = 'Back to the default layout';
            }).catch(() => {});
        }
    });

    /* Drag and drop (mouse/touchpad); up/down buttons are the keyboard alternative. */
    let dragKey = null;
    panel?.addEventListener('dragstart', e => {
        const item = e.target.closest('.cust-item');
        if (!item) return;
        dragKey = item.getAttribute('data-key');
        item.classList.add('is-dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', dragKey);
    });
    panel?.addEventListener('dragend', e => { e.target.closest('.cust-item')?.classList.remove('is-dragging'); dragKey = null; });
    panel?.addEventListener('dragover', e => {
        const over = e.target.closest('.cust-item');
        if (dragKey && over && zoneOf(over.getAttribute('data-key')) === zoneOf(dragKey)) e.preventDefault();
    });
    panel?.addEventListener('drop', e => {
        const over = e.target.closest('.cust-item');
        if (!dragKey || !over) return;
        e.preventDefault();
        const target = over.getAttribute('data-key');
        if (target === dragKey || zoneOf(target) !== zoneOf(dragKey)) return;
        const rect = over.getBoundingClientRect();
        const after = e.clientY > rect.top + rect.height / 2;
        state.order = state.order.filter(k => k !== dragKey);
        state.order.splice(state.order.indexOf(target) + (after ? 1 : 0), 0, dragKey);
        apply();
        save();
    });

    /* "⋯ → Hide this widget" with Undo */
    const toastEl = document.getElementById('undoToast');
    let lastHidden = null;
    dash.addEventListener('click', e => {
        const btn = e.target.closest('[data-widget-hide]');
        if (!btn) return;
        lastHidden = btn.getAttribute('data-widget-hide');
        setHidden(lastHidden, true);
        if (toastEl && window.bootstrap) {
            $('[data-undo-text]', toastEl).textContent = `"${labelOf(lastHidden)}" is hidden.`;
            bootstrap.Toast.getOrCreateInstance(toastEl).show();
            $('[data-undo]', toastEl).focus();
        }
    });
    $('[data-undo]', toastEl || document)?.addEventListener('click', () => {
        if (lastHidden) setHidden(lastHidden, false);
        widgetEl(lastHidden)?.querySelector('.widget-head button, a')?.focus();
        lastHidden = null;
        bootstrap.Toast.getOrCreateInstance(toastEl).hide();
    });

    apply();
})();
