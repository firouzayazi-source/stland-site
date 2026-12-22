// صفحه‌ی تنظیمات: منوی بخش‌ها، جست‌وجو، ذخیره‌ی بی بارگذاری، طراحِ دکمه‌ی بنر، پیش‌نمایش، پشتیبان
(function () {
    var app = document.querySelector('.stlh-app');
    if (!app) { return; }
    var form = app.querySelector('.stlh-form'), state = app.querySelector('.stlh-state'), save = app.querySelector('[data-save]');
    var $$ = function (s, r) { return Array.prototype.slice.call((r || app).querySelectorAll(s)); };
    app.classList.add('is-js');

    /* ─── بخش‌ها ─── */
    var nav = $$('.stlh-nav [data-go]'), panels = $$('.stlh-panel'), old = { general: 'layout', deal: 'banner' };
    function show(k, scroll) {
        k = old[k] || k;
        if (!panels.some(function (p) { return p.dataset.panel === k; })) { k = 'layout'; }
        panels.forEach(function (p) { p.classList.toggle('is-on', p.dataset.panel === k); });
        nav.forEach(function (b) {
            var on = b.dataset.go === k;
            b.setAttribute('aria-current', on ? 'true' : 'false');
            if (on && b.parentNode.scrollWidth > b.parentNode.clientWidth) {
                b.parentNode.scrollLeft += b.getBoundingClientRect().left - b.parentNode.getBoundingClientRect().left - (b.parentNode.clientWidth - b.offsetWidth) / 2;
            }
        });
        try { localStorage.setItem('stlh-set-tab', k); } catch (e) { /* خاموش است */ }
        if (scroll) { window.scrollTo(0, 0); }
        stages();
    }
    nav.forEach(function (b) { b.addEventListener('click', function () { clear(); show(b.dataset.go, true); }); });

    /* ─── جست‌وجو در همه‌ی بخش‌ها ─── */
    var q = app.querySelector('.stlh-search input'), none = app.querySelector('.stlh-noresult');
    function norm(s) { return s.toLowerCase().replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u064b-\u0655]/g, ' ').replace(/\s+/g, ' '); }
    function text(el) {
        var v = $$('input:not([type=hidden]):not([type=radio]):not([type=checkbox]),textarea', el).map(function (i) { return i.value + ' ' + i.placeholder; }).join(' ');
        return norm(el.textContent + ' ' + v);
    }
    var units = '.stlh-panel .form-table>tbody>tr,.stlh-lrow,.stlh-stagebox';
    function clear() {
        if (!q.value && !app.classList.contains('is-searching')) { return; }
        q.value = ''; app.classList.remove('is-searching'); none.hidden = true;
        $$('[data-hid]').forEach(function (e) { e.hidden = false; e.removeAttribute('data-hid'); });
        $$('.stlh-lgroup').forEach(function (g) { g.open = false; });
    }
    function hide(e, h) { if (h) { e.hidden = true; e.setAttribute('data-hid', '1'); } else if (e.hasAttribute('data-hid')) { e.hidden = false; e.removeAttribute('data-hid'); } }
    q.addEventListener('input', function () {
        var t = norm(q.value).trim();
        if (!t) { var c = nav.filter(function (b) { return b.getAttribute('aria-current') === 'true'; })[0]; clear(); show(c ? c.dataset.go : 'layout'); return; }
        app.classList.add('is-searching');
        var words = t.split(' '), n = 0;
        $$(units).forEach(function (u) { var s = text(u), ok = words.every(function (w) { return s.indexOf(w) > -1; }); hide(u, !ok); if (ok) { n++; } });
        $$('.stlh-lgroup').forEach(function (g) { var a = $$('.stlh-lrow', g).some(function (r) { return !r.hidden; }); hide(g, !a); g.open = a; });
        $$('.stlh-card').forEach(function (c) { hide(c, !$$('.form-table>tbody>tr,.stlh-lrow,.stlh-stagebox', c).some(function (r) { return !r.hidden; })); });
        panels.forEach(function (p) { p.classList.toggle('is-on', $$('.stlh-card', p).some(function (c) { return !c.hidden; })); });
        none.hidden = n > 0; stages();
    });
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });

    /* ─── ذخیره ─── */
    var dirty = false, ready = false;
    var hush;
    function say(t, c) {
        clearTimeout(hush); state.textContent = t; state.className = 'stlh-state' + (c ? ' is-' + c : '');
        if (c === 'ok') { hush = setTimeout(function () { if (!dirty) { say(''); } }, 4000); }
    }
    function touch() { if (ready && !dirty) { dirty = true; say('ذخیره نشده', 'dirty'); } }
    form.addEventListener('input', function (e) { if (e.target !== q && !e.target.matches('[type=file]')) { touch(); } });
    form.addEventListener('change', function (e) { if (e.target !== q && !e.target.matches('[type=file]')) { touch(); } });
    form.addEventListener('click', function (e) { if (e.target.closest('.stlh-mv button,.stlh-line-del,.stlh-slide-del,.stlh-line-add,.stlh-slide-add,.stlh-clear,.stlh-lreset,[data-snap]')) { touch(); } });
    if (window.jQuery) { jQuery(form).on('sortupdate', touch); }
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    function post(action, extra) {
        var d = extra instanceof FormData ? extra : new FormData();
        d.set('action', action);
        d.set('_wpnonce', form.querySelector('[name=_wpnonce]').value);
        return fetch(app.dataset.ajax, { method: 'POST', body: d, credentials: 'same-origin' }).then(function (r) {
            return r.json().catch(function () { return { success: false, data: { msg: 'سرور جواب نداد؛ دوباره بزنید.' } }; });
        }).then(function (j) { if (!j.success) { throw new Error((j.data && j.data.msg) || 'ذخیره نشد؛ دوباره بزنید.'); } return j.data || {}; });
    }
    form.addEventListener('submit', function (e) {
        if (e.defaultPrevented) { return; }
        e.preventDefault();
        var reset = e.submitter && e.submitter.classList.contains('stlh-line-reset');
        var d = new FormData(form);
        d.delete('option_page');
        if (reset) { d.set(e.submitter.name, '1'); }
        save.setAttribute('aria-busy', 'true'); say('در حال ذخیره…');
        post('stlh_save', d).then(function (r) {
            dirty = false; say('ذخیره شد ✓', 'ok');
            var t = form.querySelector('.stlh-lines-touched'), h = app.querySelector('.stlh-history-box');
            if (t) { t.value = ''; }
            if (h && r.history) { h.innerHTML = r.history; }
            if (reset) { location.reload(); }
            if (!pv.hidden) { load(); }
        }).catch(function (x) { say(x.message || 'اینترنت قطع است؛ ذخیره نشد.', 'err'); }).then(function () { save.removeAttribute('aria-busy'); });
    });
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'س')) { e.preventDefault(); form.requestSubmit(save); }
        if (e.key === 'Escape' && !pv.hidden) { close(); }
    });

    /* ─── پیوند با انتخاب ─── */
    form.addEventListener('change', function (e) {
        if (!e.target.matches('[data-linksel]')) { return; }
        var i = e.target.parentNode.querySelector('input'), c = e.target.value === '*';
        i.hidden = !c; i.value = c ? '' : e.target.value;
        if (c) { i.focus(); }
    });

    /* ─── طراحِ دکمه‌ی بنر ─── */
    var box = app.querySelector('.stlh-stagebox'), cur = 'm';
    function scale(st) { return st.clientWidth / st.dataset.w; }
    function stages() {
        $$('.stlh-stage', box).forEach(function (st) {
            if (st.hidden || !st.clientWidth) { return; }
            var k = scale(st), inn = st.firstElementChild;
            inn.style.transform = 'scale(' + k + ')';
            st.style.height = inn.offsetHeight * k + 'px';
        });
    }
    function put(st, x, y) {
        x = Math.round(Math.max(0, Math.min(100, x))); y = Math.round(Math.max(0, Math.min(100, y)));
        var c = st.querySelector('.stlh-cta');
        c.style.left = x + '%'; c.style.top = y + '%'; c.style.transform = 'translate(-' + x + '%,-' + y + '%)';
        st.querySelector('input').value = x + ',' + y;
    }
    function xy(st) { return st.querySelector('input').value.split(',').map(Number); }
    if (box) {
        $$('.stlh-stage', box).forEach(function (st) {
            var c = st.querySelector('.stlh-cta'), g = null;
            c.addEventListener('pointerdown', function (e) {
                var r = c.getBoundingClientRect(); g = { dx: e.clientX - r.left, dy: e.clientY - r.top };
                c.setPointerCapture(e.pointerId); c.classList.add('is-drag'); e.preventDefault();
            });
            c.addEventListener('pointermove', function (e) {
                if (!g) { return; }
                var s = st.getBoundingClientRect(), r = c.getBoundingClientRect();
                put(st, (e.clientX - g.dx - s.left) / Math.max(1, s.width - r.width) * 100, (e.clientY - g.dy - s.top) / Math.max(1, s.height - r.height) * 100);
                touch();
            });
            ['pointerup', 'pointercancel'].forEach(function (n) { c.addEventListener(n, function () { g = null; c.classList.remove('is-drag'); }); });
            c.addEventListener('keydown', function (e) {
                var m = { ArrowLeft: [-2, 0], ArrowRight: [2, 0], ArrowUp: [0, -2], ArrowDown: [0, 2] }[e.key];
                if (m) { var p = xy(st); put(st, p[0] + m[0], p[1] + m[1]); touch(); e.preventDefault(); }
            });
            $$('img', st).forEach(function (i) { i.addEventListener('load', stages); });
        });
        $$('[data-stage]', box).forEach(function (b) {
            b.addEventListener('click', function () {
                cur = b.dataset.stage;
                $$('[data-stage]', box).forEach(function (o) { o.setAttribute('aria-selected', o === b ? 'true' : 'false'); });
                $$('.stlh-stage', box).forEach(function (s) { s.hidden = s.dataset.dev !== cur; });
                stages();
            });
        });
        $$('[data-snap]', box).forEach(function (b) {
            b.addEventListener('click', function () { var p = b.dataset.snap.split(','); put(box.querySelector('.stlh-stage[data-dev=' + cur + ']'), +p[0], +p[1]); });
        });
        var live = function () {
            var val = function (k) { var r = form.querySelector('[name$="[' + k + ']"]:checked'); return r ? r.value : ''; };
            var lab = form.querySelector('[data-cta-label]'), col = form.querySelector('[data-accent]');
            $$('.stlh-cta', box).forEach(function (c) {
                c.className = 'stlh-cta stlh-cta--' + val('cta_style') + ' stlh-cta--' + val('cta_size');
                c.querySelector('[data-cta-text]').textContent = lab.value.trim() || lab.placeholder;
                c.querySelector('svg').style.display = val('cta_arrow') ? '' : 'none';
                c.parentNode.style.setProperty('--stlh-cta-c', col.value);
            });
            box.classList.toggle('is-off', !val('cta_on'));
        };
        form.addEventListener('input', live); form.addEventListener('change', live); live();
        window.addEventListener('resize', stages);
    }

    /* ─── پیش‌نمایش ─── */
    var pv = app.querySelector('.stlh-pv'), frame = pv.querySelector('iframe'), f = pv.querySelector('.stlh-pv-f'), dev = 'm', opener;
    document.body.appendChild(pv); pv.classList.add('stlh-app', 'is-js'); pv.style.margin = 0; pv.style.maxWidth = 'none';
    function size() {
        if (pv.hidden) { return; }
        var b = pv.querySelector('.stlh-pv-b'), cs = getComputedStyle(b), W = b.clientWidth - parseFloat(cs.paddingLeft) * 2, H = b.clientHeight - parseFloat(cs.paddingTop) * 2;
        var w = dev === 'm' ? 390 : 1366, bd = f.offsetWidth - f.clientWidth, k = Math.min(1, (W - bd) / w), h = dev === 'm' ? Math.min(H - bd, 844) : H - bd;
        f.style.width = w * k + bd + 'px'; f.style.height = h + bd + 'px';
        frame.style.width = w + 'px'; frame.style.height = h / k + 'px'; frame.style.transform = 'scale(' + k + ')';
    }
    function load() { frame.src = app.dataset.preview + '&stlh_dev=' + dev + '&t=' + Date.now(); }
    function close() { pv.hidden = true; frame.removeAttribute('src'); document.body.style.overflow = ''; if (opener) { opener.focus(); } }
    app.querySelector('[data-pv-open]').addEventListener('click', function () {
        opener = this; pv.hidden = false; document.body.style.overflow = 'hidden'; f.dataset.d = dev; size(); load(); pv.querySelector('[data-pv-close]').focus();
    });
    pv.querySelector('[data-pv-close]').addEventListener('click', close);
    $$('[data-pv]', pv).forEach(function (b) {
        b.addEventListener('click', function () { dev = b.dataset.pv; f.dataset.d = dev; $$('[data-pv]', pv).forEach(function (o) { o.setAttribute('aria-selected', o === b ? 'true' : 'false'); }); size(); load(); });
    });
    window.addEventListener('resize', size);

    /* ─── پشتیبان ─── */
    app.addEventListener('click', function (e) {
        var b = e.target.closest('[data-restore]');
        if (!b || !window.confirm('تنظیمات به این حالت برگردد؟ حالتِ فعلی هم در همین فهرست می‌ماند.')) { return; }
        var d = new FormData(); d.set('id', b.dataset.restore); b.disabled = true;
        post('stlh_restore', d).then(function () { dirty = false; location.reload(); }).catch(function (x) { b.disabled = false; say(x.message, 'err'); });
    });
    var imp = app.querySelector('[data-import]');
    imp.addEventListener('change', function () {
        var file = imp.files[0];
        if (!file || !window.confirm('تنظیماتِ این فایل جای تنظیماتِ فعلی بنشیند؟')) { imp.value = ''; return; }
        file.text().then(function (t) { var d = new FormData(); d.set('json', t); return post('stlh_import', d); })
            .then(function () { dirty = false; location.reload(); }).catch(function (x) { imp.value = ''; say(x.message, 'err'); });
    });

    var start = 'layout';
    try { start = (location.hash || '').slice(1) || localStorage.getItem('stlh-set-tab') || start; } catch (e) { /* خاموش است */ }
    show(start);
    setTimeout(function () { ready = true; }, 400);
})();
