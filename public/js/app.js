/* LabTrack front-end helpers (no build step required). */
(function () {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    /* ---------- Sidebar: icon rail on desktop, drawer below 992 px ---------- */
    const root = document.documentElement;
    const sidebar = $('.lt-sidebar');
    const backdrop = $('.lt-backdrop');
    const SIDEBAR_KEY = 'lt-sidebar';
    const isDrawer = () => window.matchMedia('(max-width: 991.98px)').matches;
    const isCollapsed = () => !isDrawer() && root.getAttribute('data-sidebar') === 'collapsed';
    const hamburgers = $$('[data-toggle-sidebar]');
    const collapseBtns = $$('[data-sidebar-toggle]');

    const syncSidebarUi = () => {
        const collapsed = root.getAttribute('data-sidebar') === 'collapsed';
        collapseBtns.forEach(b => {
            b.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            const label = $('.lt-label', b);
            if (label) label.textContent = collapsed ? 'Expand menu' : 'Collapse menu';
            b.setAttribute('data-nav-tip', (collapsed ? 'Expand menu' : 'Collapse menu') + ' (Ctrl+B)');
        });
    };
    const setCollapsed = (collapsed, remember = true) => {
        root.setAttribute('data-sidebar', collapsed ? 'collapsed' : 'expanded');
        if (remember) { try { localStorage.setItem(SIDEBAR_KEY, collapsed ? 'collapsed' : 'expanded'); } catch (_) { /* ignore */ } }
        syncSidebarUi();
        window.dispatchEvent(new Event('resize')); // charts re-measure
    };
    const openDrawer = () => {
        sidebar?.classList.add('show'); backdrop?.classList.add('show');
        hamburgers.forEach(b => b.setAttribute('aria-expanded', 'true'));
        $('.lt-nav a', sidebar)?.focus();
    };
    const closeDrawer = (returnFocus = true) => {
        if (!sidebar?.classList.contains('show')) return;
        sidebar.classList.remove('show'); backdrop?.classList.remove('show');
        hamburgers.forEach(b => b.setAttribute('aria-expanded', 'false'));
        if (returnFocus) hamburgers[0]?.focus();
    };
    const toggleSidebar = () => {
        if (isDrawer()) { sidebar?.classList.contains('show') ? closeDrawer() : openDrawer(); }
        else setCollapsed(!isCollapsed());
    };

    hamburgers.forEach(btn => btn.addEventListener('click', toggleSidebar));
    collapseBtns.forEach(btn => btn.addEventListener('click', toggleSidebar));
    backdrop?.addEventListener('click', () => closeDrawer());
    $$('.lt-nav a', sidebar || document).forEach(a => a.addEventListener('click', () => closeDrawer(false)));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && sidebar?.classList.contains('show')) { closeDrawer(); return; }
        const typing = e.target.closest('input, textarea, select, [contenteditable="true"]');
        const shortcut = ((e.ctrlKey || e.metaKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'b') || (e.key === '[' && !e.ctrlKey && !e.metaKey && !e.altKey);
        if (shortcut && !typing && sidebar) { e.preventDefault(); toggleSidebar(); }
    });
    // Without a saved choice, follow the width defaults when the window is resized.
    window.addEventListener('resize', () => {
        if (!isDrawer()) closeDrawer(false);
        let saved = null; try { saved = localStorage.getItem(SIDEBAR_KEY); } catch (_) { /* ignore */ }
        if (!saved) { root.setAttribute('data-sidebar', window.innerWidth >= 1280 ? 'expanded' : 'collapsed'); syncSidebarUi(); }
    });
    syncSidebarUi();
    // Turn transitions back on after the first paint.
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('lt-preload')));

    // Labels as tooltips while the sidebar is an icon rail (hover and keyboard focus).
    if (window.bootstrap && sidebar) {
        $$('[data-nav-tip]', sidebar).forEach(el => {
            const tip = new bootstrap.Tooltip(el, { title: () => el.getAttribute('data-nav-tip'), placement: 'right', trigger: 'hover focus', container: 'body', customClass: 'nav-tooltip' });
            el.addEventListener('show.bs.tooltip', e => { if (!isCollapsed()) e.preventDefault(); });
            el.addEventListener('click', () => tip.hide());
        });
    }

    /* ---------- Submit buttons: spinner + disabled to prevent double submission ---------- */
    document.addEventListener('submit', e => {
        const form = e.target;
        if (e.defaultPrevented || form.method.toLowerCase() === 'get' || form.hasAttribute('data-no-loading')) return;
        // Forms that ask for confirmation are only "sending" once confirmed.
        if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== '1') return;
        const btn = (e.submitter && form.contains(e.submitter) ? e.submitter : null) || $('[type="submit"], button:not([type])', form);
        if (!btn || btn.classList.contains('is-loading')) return;
        setTimeout(() => {
            if (e.defaultPrevented) return;
            btn.classList.add('is-loading');
            btn.setAttribute('aria-busy', 'true');
            btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border" aria-hidden="true"></span>');
            $$('button[type="submit"], button:not([type])', form).forEach(b => { b.disabled = true; });
        }, 0); // after the browser has captured the submitter's name/value
    });
    // Back/forward cache: re-enable buttons when the page is shown again.
    window.addEventListener('pageshow', ev => {
        if (!ev.persisted) return;
        $$('.btn.is-loading').forEach(b => { b.classList.remove('is-loading'); b.disabled = false; b.removeAttribute('aria-busy'); $('.spinner-border', b)?.remove(); });
    });

    /* ---------- Styled confirmation before submitting (replaces window.confirm) ---------- */
    const confirmModalEl = document.getElementById('confirmModal');
    const CONFIRM_ICONS = { danger: 'bi-trash3', warning: 'bi-exclamation-triangle', success: 'bi-check2-circle', primary: 'bi-question-lg' };
    let pendingForm = null;
    let pendingSubmitter = null;

    document.addEventListener('submit', e => {
        const form = e.target;
        const msg = form.getAttribute('data-confirm');
        if (!msg) return;
        if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }

        e.preventDefault();
        if (!confirmModalEl || !window.bootstrap) {           // fallback
            if (window.confirm(msg)) { form.dataset.confirmed = '1'; form.requestSubmit(e.submitter || undefined); }
            return;
        }

        const variant = form.getAttribute('data-confirm-variant') || 'primary';
        const icon = form.getAttribute('data-confirm-icon') || CONFIRM_ICONS[variant] || CONFIRM_ICONS.primary;
        $('[data-confirm-title]', confirmModalEl).textContent = form.getAttribute('data-confirm-title') || 'Please confirm';
        $('[data-confirm-message]', confirmModalEl).textContent = msg;
        $('[data-confirm-icon-wrap]', confirmModalEl).className = 'confirm-icon mx-auto mb-3 bg-soft-' + variant;
        $('[data-confirm-icon]', confirmModalEl).className = 'bi ' + icon;
        const ok = $('[data-confirm-ok]', confirmModalEl);
        ok.className = 'btn flex-fill btn-' + variant;
        ok.textContent = form.getAttribute('data-confirm-ok') || 'Confirm';

        pendingForm = form;
        pendingSubmitter = e.submitter || null;
        bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
    });

    if (confirmModalEl) {
        $('[data-confirm-ok]', confirmModalEl).addEventListener('click', () => {
            if (!pendingForm) return;
            const form = pendingForm, submitter = pendingSubmitter;
            pendingForm = pendingSubmitter = null;
            const ok = $('[data-confirm-ok]', confirmModalEl);
            ok.disabled = true;
            ok.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>' + ok.textContent;
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
        });
        confirmModalEl.addEventListener('shown.bs.modal', () => $('[data-confirm-ok]', confirmModalEl).focus());
        confirmModalEl.addEventListener('hidden.bs.modal', () => {
            pendingForm = pendingSubmitter = null;
            $('[data-confirm-ok]', confirmModalEl).disabled = false;
        });
    }

    /* ---------- Reusable modal forms (add / edit share one modal) ----------
       Trigger button attributes:
         data-bs-toggle="modal" data-bs-target="#id"
         data-action="url" data-method="POST|PUT" data-title="..." data-submit="..."
         data-fill='{"field": "value"}'   (fields to populate; others are cleared)  */
    function setField(form, name, value) {
        let fields = $$(`[name="${CSS.escape(name)}"]`, form);
        // Leave hidden fallbacks (e.g. checkbox "0" values) alone when a visible field exists.
        if (fields.some(f => f.type !== 'hidden')) fields = fields.filter(f => f.type !== 'hidden');
        fields.forEach(f => {
            if (f.type === 'checkbox' || f.type === 'radio') {
                f.checked = f.type === 'checkbox' ? !!value && value !== '0' : String(f.value) === String(value);
            } else if (f.type !== 'file') {
                f.value = value ?? '';
            }
            f.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    function resetForm(form) {
        $$('input, select, textarea', form).forEach(f => {
            if (f.type === 'hidden' && f.hasAttribute('data-clear')) { f.value = ''; return; }
            if (['hidden', 'submit', 'button'].includes(f.type) || f.hasAttribute('data-keep')) return;
            f.classList.remove('is-valid');
            if (f.type === 'checkbox' || f.type === 'radio') { f.checked = f.defaultChecked && f.hasAttribute('data-default-checked'); return; }
            if (f.tagName === 'SELECT') { f.value = f.getAttribute('data-default') ?? (f.options[0]?.value ?? ''); return; }
            f.value = f.getAttribute('data-default') ?? '';
        });
        $$('.is-invalid', form).forEach(el => el.classList.remove('is-invalid'));
        $$('.invalid-feedback.server', form).forEach(el => el.remove());
        $$('.alert.server', form).forEach(el => el.remove());
    }

    $$('.modal[data-modal-form]').forEach(modal => {
        modal.addEventListener('show.bs.modal', e => {
            const trigger = e.relatedTarget;
            const form = $('form', modal);
            if (!trigger || !form || !trigger.hasAttribute('data-action')) return;

            resetForm(form);
            form.action = trigger.getAttribute('data-action');
            const method = trigger.getAttribute('data-method') || 'POST';
            const m = $('input[name="_method"]', form); if (m) m.value = method;
            const ma = $('input[name="_modal_action"]', form); if (ma) ma.value = form.action;
            const mm = $('input[name="_modal_method"]', form); if (mm) mm.value = method;

            const title = trigger.getAttribute('data-title');
            if (title && $('.modal-title', modal)) $('.modal-title', modal).textContent = title;
            const mt = $('input[name="_modal_title"]', form); if (mt && title) mt.value = title;
            const submit = trigger.getAttribute('data-submit');
            if (submit && $('[type="submit"]', form)) $('[type="submit"]', form).textContent = submit;

            let fill = {};
            try { fill = JSON.parse(trigger.getAttribute('data-fill') || '{}'); } catch (_) { /* ignore */ }
            Object.entries(fill).forEach(([k, v]) => setField(form, k, v));

            // Optional show/hide of parts in the modal
            $$('[data-show-when-method]', modal).forEach(el => {
                el.classList.toggle('d-none', el.getAttribute('data-show-when-method') !== method);
            });
        });
    });

    /* Re-open the modal that had validation errors after a redirect back. */
    const reopen = document.body.getAttribute('data-reopen-modal');
    if (reopen && window.bootstrap) {
        const modal = document.getElementById(reopen);
        if (modal) {
            const form = $('form', modal);
            const action = document.body.getAttribute('data-reopen-action');
            const method = document.body.getAttribute('data-reopen-method');
            if (form && action) form.action = action;
            if (form && method && $('input[name="_method"]', form)) $('input[name="_method"]', form).value = method;
            if (form && $('input[name="_modal_action"]', form)) $('input[name="_modal_action"]', form).value = action || form.action;
            if (form && $('input[name="_modal_method"]', form)) $('input[name="_modal_method"]', form).value = method || 'POST';
            $$('[data-show-when-method]', modal).forEach(el => {
                el.classList.toggle('d-none', el.getAttribute('data-show-when-method') !== (method || 'POST'));
            });
            const title = document.body.getAttribute('data-reopen-title');
            if (title && $('.modal-title', modal)) $('.modal-title', modal).textContent = title;
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    }

    /* ---------- Searchable active-account picker ----------
       <input data-account-search="hiddenInputId" list="datalistId"> */
    $$('[data-account-search]').forEach(input => {
        const hidden = document.getElementById(input.getAttribute('data-account-search'));
        const list = document.getElementById(input.getAttribute('list'));
        const hint = input.parentElement.querySelector('[data-account-hint]');
        const sync = () => {
            const match = $$('option', list).find(o => o.value === input.value);
            hidden.value = match ? match.getAttribute('data-id') : '';
            input.classList.toggle('is-valid', !!match);
            if (hint) hint.textContent = match ? 'Account selected.' : (input.value ? 'Keep typing and choose a matching active account.' : 'Start typing to select a matching active account.');
        };
        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        // Restore the visible label when the hidden id is filled by the modal helper.
        hidden?.addEventListener('change', () => {
            const match = $$('option', list).find(o => o.getAttribute('data-id') === hidden.value);
            if (match) { input.value = match.value; input.classList.add('is-valid'); }
        });
        if (hidden?.value) hidden.dispatchEvent(new Event('change'));
    });

    /* ---------- "Last used by" hint on equipment selects ---------- */
    $$('select[data-last-used-target]').forEach(select => {
        const target = document.getElementById(select.getAttribute('data-last-used-target'));
        const update = () => {
            const opt = select.selectedOptions[0];
            const last = opt?.getAttribute('data-last');
            if (!target) return;
            if (!select.value) { target.classList.add('d-none'); return; }
            target.classList.remove('d-none');
            target.innerHTML = last
                ? '<i class="bi bi-person-badge me-1"></i><strong>Last used by:</strong> ' + escapeHtml(last)
                : '<i class="bi bi-info-circle me-1"></i>No recorded use yet for this unit.';
        };
        select.addEventListener('change', update);
        update();
    });

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /* ---------- Booking form: student rows + live count ---------- */
    const studentList = $('#student-list');
    if (studentList) {
        const template = $('#student-row-template');
        const countEl = $('#student-count');
        const capWarn = $('#capacity-warning');
        let index = parseInt(studentList.getAttribute('data-next-index') || '0', 10);

        const renumber = () => {
            const rows = $$('.student-row', studentList);
            rows.forEach((row, i) => { $('.row-num', row).textContent = i + 1; });
            const named = rows.filter(r => $('input[type="text"]', r).value.trim() !== '').length;
            countEl.textContent = named;
            const capacity = parseInt(studentList.getAttribute('data-capacity') || '0', 10);
            if (capWarn) {
                capWarn.classList.toggle('d-none', !(capacity > 0 && named > capacity));
                const num = $('[data-cap-num]', capWarn);
                if (num) num.textContent = capacity;
            }
            refreshUnitOptions();
        };

        // A unit can only be assigned to one student: disable units chosen in other rows.
        const refreshUnitOptions = () => {
            const selects = $$('select.unit-select', studentList);
            const chosen = selects.map(s => s.value).filter(Boolean);
            selects.forEach(s => {
                $$('option', s).forEach(o => {
                    if (!o.value) return;
                    o.disabled = o.value !== s.value && chosen.includes(o.value);
                });
            });
        };

        const addRow = (name = '') => {
            const html = template.innerHTML.replaceAll('__INDEX__', index++);
            const wrap = document.createElement('div');
            wrap.innerHTML = html.trim();
            const row = wrap.firstElementChild;
            $('input[type="text"]', row).value = name;
            studentList.appendChild(row);
            renumber();
            return row;
        };

        studentList.addEventListener('input', renumber);
        studentList.addEventListener('change', renumber);
        studentList.addEventListener('click', e => {
            const btn = e.target.closest('[data-remove-student]');
            if (!btn) return;
            btn.closest('.student-row').remove();
            if (!$$('.student-row', studentList).length) addRow();
            renumber();
        });
        $('#add-student')?.addEventListener('click', () => { $('input[type="text"]', addRow()).focus(); });

        // Paste a list of names (one per line)
        $('#bulk-add')?.addEventListener('click', () => {
            const ta = $('#bulk-names');
            const names = ta.value.split(/\r?\n|;/).map(n => n.trim()).filter(Boolean);
            if (!names.length) return;
            // Fill empty rows first
            const empties = $$('.student-row input[type="text"]', studentList).filter(i => !i.value.trim());
            names.forEach(n => {
                const empty = empties.shift();
                if (empty) empty.value = n; else addRow(n);
            });
            ta.value = '';
            renumber();
        });

        // Auto-assign free units in order
        $('#auto-assign')?.addEventListener('click', () => {
            const selects = $$('select.unit-select', studentList);
            selects.forEach(s => {
                const row = s.closest('.student-row');
                if (s.value || !$('input[type="text"]', row).value.trim()) return;
                const chosen = selects.map(x => x.value).filter(Boolean);
                const free = $$('option', s).find(o => o.value && !chosen.includes(o.value));
                if (free) s.value = free.value;
            });
            renumber();
        });

        if (!$$('.student-row', studentList).length) addRow();
        renumber();
    }

    /* ---------- Toggle reporter type field on account form ---------- */
    $$('select[data-role-select]').forEach(sel => {
        const target = document.getElementById(sel.getAttribute('data-role-select'));
        const update = () => target?.classList.toggle('d-none', sel.value !== 'reporter');
        sel.addEventListener('change', update);
        update();
    });

    /* ---------- Auto-refresh (overstay checks) when no modal is open ---------- */
    const refreshSecs = parseInt(document.body.getAttribute('data-autorefresh') || '0', 10);
    if (refreshSecs > 0) {
        setInterval(() => {
            const typing = document.activeElement && ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName);
            if (!document.querySelector('.modal.show, .offcanvas.show, .dropdown-menu.show, .toast.show') && !typing) window.location.reload();
        }, refreshSecs * 1000);
    }

    /* ---------- Booking form: laboratory, class lists, weekly repeat ---------- */
    const labSelect = $('#lab-select');
    if (labSelect && studentList) {
        const caps = JSON.parse(labSelect.getAttribute('data-capacities') || '{}');
        const capLabel = $('#capacity-label');
        const syncLab = () => {
            const lab = labSelect.value;
            $$('select.unit-select', studentList).forEach(s => {
                $$('option', s).forEach(o => {
                    if (!o.value) return;
                    const other = o.getAttribute('data-lab') !== lab;
                    o.hidden = other;
                    if (other && o.selected) s.value = '';
                });
            });
            const cap = parseInt(caps[lab] || '0', 10);
            studentList.setAttribute('data-capacity', cap);
            if (capLabel) capLabel.textContent = cap || 'not limited';
            studentList.dispatchEvent(new Event('change'));
        };
        labSelect.addEventListener('change', syncLab);
        // New rows inherit the lab filter.
        new MutationObserver(syncLab).observe(studentList, { childList: true });
        syncLab();
    }

    const rosterData = $('#roster-data');
    if (rosterData && studentList) {
        const rosters = JSON.parse(rosterData.textContent || '{}');
        const sectionInput = $('input[name="section"]');
        const teacherInput = $('input[name="teacher_in_charge"]');
        const loadBtn = $('#load-roster');
        const hint = $('#roster-hint');
        const find = () => {
            const key = Object.keys(rosters).find(k => k.toLowerCase() === (sectionInput.value || '').trim().toLowerCase());
            return key ? { name: key, ...rosters[key] } : null;
        };
        const refresh = () => {
            const r = find();
            if (loadBtn) loadBtn.disabled = !r || !r.students.length;
            if (hint) hint.textContent = r ? `Class list found: ${r.students.length} student(s).` : 'Type a section with a saved class list to load its students.';
        };
        sectionInput?.addEventListener('input', refresh);
        loadBtn?.addEventListener('click', () => {
            const r = find();
            if (!r) return;
            const named = $$('.student-row input[type="text"]', studentList).filter(i => i.value.trim());
            if (named.length && !window.confirm(`Replace the ${named.length} name(s) already entered with the class list of ${r.name}?`)) return;
            $$('.student-row', studentList).forEach(row => row.remove());
            const tpl = $('#student-row-template');
            let index = parseInt(studentList.getAttribute('data-next-index') || '0', 10) + 1000;
            r.students.forEach(name => {
                const wrap = document.createElement('div');
                wrap.innerHTML = tpl.innerHTML.replaceAll('__INDEX__', index++).trim();
                const row = wrap.firstElementChild;
                $('input[type="text"]', row).value = name;
                studentList.appendChild(row);
            });
            if (teacherInput && !teacherInput.value.trim() && r.teacher) teacherInput.value = r.teacher;
            studentList.dispatchEvent(new Event('input'));
        });
        refresh();
    }

    $$('[data-toggle-target]').forEach(cb => {
        const target = document.getElementById(cb.getAttribute('data-toggle-target'));
        const update = () => target?.classList.toggle('d-none', !cb.checked);
        cb.addEventListener('change', update);
        update();
    });

    /* ---------- Colour theme (light / dark / same as device) ---------- */
    const THEME_KEY = 'lt-theme';
    const mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const themePref = () => { try { return localStorage.getItem(THEME_KEY) || 'auto'; } catch (_) { return 'auto'; } };
    function applyTheme(pref) {
        const dark = pref === 'dark' || (pref === 'auto' && !!mq && mq.matches);
        const root = document.documentElement;
        const changed = root.getAttribute('data-bs-theme') !== (dark ? 'dark' : 'light');
        root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        root.setAttribute('data-theme-pref', pref);
        $$('[data-theme-icon]').forEach(i => { i.className = 'bi ' + (pref === 'auto' ? 'bi-circle-half' : dark ? 'bi-moon-stars' : 'bi-sun'); });
        $$('[data-theme-set]').forEach(b => {
            const on = b.getAttribute('data-theme-set') === pref;
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            $('.bi-check2', b)?.classList.toggle('d-none', !on);
        });
        if (changed) document.dispatchEvent(new CustomEvent('lt:theme', { detail: { dark } }));
    }
    $$('[data-theme-set]').forEach(b => b.addEventListener('click', () => {
        const pref = b.getAttribute('data-theme-set');
        try { localStorage.setItem(THEME_KEY, pref); } catch (_) { /* storage blocked: still applies for this page */ }
        applyTheme(pref);
    }));
    mq?.addEventListener?.('change', () => { if (themePref() === 'auto') applyTheme('auto'); });
    applyTheme(themePref());

    /* ---------- Charts that follow the theme ----------
       LT.chart(canvas, () => config) builds a Chart.js chart and rebuilds it when the theme changes. */
    const css = name => getComputedStyle(document.documentElement).getPropertyValue('--lt-' + name).trim();
    const charts = [];
    window.LT = {
        color: css,
        chart(el, factory) {
            if (!el || !window.Chart) return null;
            const entry = { el, factory, chart: null };
            const build = () => {
                entry.chart?.destroy();
                Chart.defaults.color = css('chart-text');
                Chart.defaults.borderColor = css('chart-grid');
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                entry.chart = new Chart(el, factory(css));
            };
            entry.build = build;
            build();
            charts.push(entry);
            return entry;
        },
    };
    document.addEventListener('lt:theme', () => charts.forEach(c => c.build()));

    /* ---------- Live clock in the top bar ---------- */
    const clock = $('[data-clock]');
    if (clock && window.Intl) {
        const tz = document.querySelector('meta[name="app-timezone"]')?.content || undefined;
        const fmt = new Intl.DateTimeFormat('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', timeZone: tz });
        const tick = () => {
            const p = Object.fromEntries(fmt.formatToParts(new Date()).map(x => [x.type, x.value]));
            clock.textContent = `${p.weekday}, ${p.month} ${p.day}, ${p.year} · ${p.hour}:${p.minute} ${p.dayPeriod}`;
        };
        tick();
        setInterval(tick, 20000);
    }

    /* ---------- Success alerts close themselves (paused while hovered or focused) ---------- */
    $$('.alert[data-autodismiss]').forEach(alertEl => {
        const delay = parseInt(alertEl.getAttribute('data-autodismiss'), 10) || 5000;
        let timer = null;
        const start = () => { timer = setTimeout(() => window.bootstrap?.Alert.getOrCreateInstance(alertEl).close(), delay); };
        const pause = () => { clearTimeout(timer); timer = null; };
        alertEl.addEventListener('mouseenter', pause);
        alertEl.addEventListener('focusin', pause);
        alertEl.addEventListener('mouseleave', () => { if (!alertEl.contains(document.activeElement)) start(); });
        alertEl.addEventListener('focusout', () => { if (!alertEl.matches(':hover')) start(); });
        start();
    });

    /* ---------- Modals: divider above the footer only when the body scrolls ---------- */
    $$('.modal').forEach(modal => {
        const body = $('.modal-body', modal);
        const content = $('.modal-content', modal);
        if (!body || !content) return;
        const check = () => content.classList.toggle('is-scrolling', body.scrollHeight > body.clientHeight + 1);
        modal.addEventListener('shown.bs.modal', check);
        window.addEventListener('resize', () => { if (modal.classList.contains('show')) check(); });
    });

    /* ---------- Bootstrap tooltips ---------- */
    if (window.bootstrap) {
        $$('[data-bs-toggle="tooltip"], .btn-icon[title], [data-tip]').forEach(el => {
            const tip = bootstrap.Tooltip.getOrCreateInstance(el, { title: el.getAttribute('data-tip') || el.getAttribute('title'), trigger: 'hover focus', container: 'body' });
            // Hide the tooltip when the button opens a modal or dropdown.
            el.addEventListener('click', () => tip.hide());
        });
    }
})();
