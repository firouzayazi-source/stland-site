// «استوک لند ← نرم‌افزارها»: ردیف‌های تکراری، عکس، بارگذاریِ فایل، ترتیب و روشن/خاموش
(function ($) {
    var app = document.querySelector('.stlh-sf');
    if (!app) { return; }
    var state = app.querySelector('.stlh-state'), form = app.matches('[data-edit]') ? app : null, dirty = false, busy = 0;
    function say(t, c) { state.textContent = t; state.className = 'stlh-state' + (c ? ' is-' + c : ''); }
    function touch() { if (form && !dirty) { dirty = true; say('ذخیره نشده', 'dirty'); } }
    function all(s, r) { return Array.prototype.slice.call((r || app).querySelectorAll(s)); }
    function send(action, data) {
        var d = new FormData();
        d.append('action', action); d.append('_wpnonce', app.dataset.nonce);
        Object.keys(data).forEach(function (k) { d.append(k, data[k]); });
        return fetch(app.dataset.ajax, { method: 'POST', body: d, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
            if (!j.success) { throw new Error((j.data && j.data.msg) || ''); }
            return j.data;
        });
    }

    /* ─── جابه‌جایی ─── */
    function step(btn, sel) {
        var el = btn.closest(sel), up = btn.hasAttribute('data-up'), to = up ? el.previousElementSibling : el.nextElementSibling;
        if (!to) { return false; }
        el.parentNode.insertBefore(up ? el : to, up ? to : el);
        btn.focus();
        return true;
    }

    /* ═══ فهرست ═══ */
    if (!form) {
        var order = function (ul) {
            say('در حال ذخیره…');
            send('stlh_soft_quick', { order: Array.prototype.map.call(ul.children, function (l) { return l.dataset.id; }).join(',') })
                .then(function () { say('ترتیب ذخیره شد ✓', 'ok'); }).catch(function () { say('ترتیب ذخیره نشد؛ دوباره امتحان کنید.', 'err'); });
        };
        all('.stlh-sf-list').forEach(function (ul) {
            $(ul).sortable({ handle: '> .stlh-sf-i > .stlh-grip', items: '> li', axis: 'y', update: function (e) { e.stopPropagation(); order(ul); } });
        });
        app.addEventListener('click', function (e) {
            var b = e.target.closest('[data-up],[data-down]');
            if (b && step(b, 'li')) { order(b.closest('ul')); }
        });
        app.addEventListener('change', function (e) {
            if (!e.target.matches('[data-on]')) { return; }
            var c = e.target, on = c.checked, t = c.nextElementSibling;
            c.disabled = true; say('در حال ذخیره…');
            send('stlh_soft_quick', { id: c.closest('li').dataset.id, on: on ? '1' : '' })
                .then(function () { t.textContent = on ? 'روشن' : 'پیش‌نویس'; say(on ? 'روشن شد ✓' : 'پیش‌نویس شد ✓', 'ok'); })
                .catch(function () { c.checked = !on; say('ذخیره نشد؛ دوباره امتحان کنید.', 'err'); })
                .then(function () { c.disabled = false; });
        });
        return;
    }

    /* ═══ ویرایش ═══ */
    function when(row) { // هر خانه فقط وقتی به کار می‌آید دیده شود
        all('[data-when]', row).forEach(function (f) {
            f.hidden = !f.dataset.when.split('&').every(function (c) {
                var p = c.split('='), r = row.querySelector('[data-k="' + p[0] + '"]:checked');
                return r && p[1].split(',').indexOf(r.value) > -1;
            });
        });
    }
    function head(row) {
        var b = row.querySelector('summary b'), i = row.querySelector('[name$="[' + b.dataset.t + ']"]');
        b.textContent = (i && i.value.trim()) || b.dataset.e;
    }
    all('.stlh-sf-row, .stlh-sf-when').forEach(when);
    all('.stlh-sf-rows').forEach(function (r) { $(r).sortable({ handle: 'summary .stlh-grip', items: '> .stlh-sf-row', axis: 'y', update: touch }); });
    all('.stlh-sf-shots').forEach(function (r) { $(r).sortable({ items: '> .stlh-sf-shot', update: shots }); });

    form.addEventListener('input', function (e) {
        if (e.target.matches('[data-file]')) { return; }
        if (e.target.matches('[data-num]')) {
            var n = e.target.value.replace(/[۰-۹]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c); }).replace(/\D/g, '');
            e.target.value = n.replace(/\B(?=(\d{3})+$)/g, ',');
        }
        touch();
        var row = e.target.closest('.stlh-sf-row');
        if (row) { head(row); }
    });
    form.addEventListener('change', function (e) {
        var row = e.target.closest('.stlh-sf-row'), box = e.target.closest('.stlh-sf-row, .stlh-sf-when');
        if (box && e.target.matches('[data-k]')) { when(box); }
        if (e.target.matches('[data-file]')) { upload(e.target); }
    });
    all('[data-num]').forEach(function (i) { i.value = i.value.replace(/\B(?=(\d{3})+$)/g, ','); });

    function shots() {
        form.querySelector('[name=shots]').value = all('.stlh-sf-shot').map(function (s) { return s.dataset.id; }).join(',');
        touch();
    }
    function pick(multiple, done) {
        var f = wp.media({ title: 'انتخاب عکس', button: { text: 'همین' }, library: { type: 'image' }, multiple: multiple });
        f.on('select', function () { f.state().get('selection').each(function (a) { a = a.toJSON(); done(a.id, ((a.sizes && a.sizes.thumbnail) || a).url); }); });
        f.open();
    }
    function img(url) { var i = new Image(); i.src = url; i.alt = ''; return i; }

    form.addEventListener('click', function (e) {
        var b = e.target.closest('button,a'), row, box;
        if (!b) { return; }
        if (b.closest('summary')) { e.preventDefault(); }
        if (b.matches('[data-up],[data-down]')) { if (step(b, '.stlh-sf-row')) { touch(); } }
        if (b.matches('[data-del]')) {
            row = b.closest('.stlh-sf-row');
            var full = all('input[type=text],input[type=url],textarea', row).some(function (i) { return i.value.trim(); });
            if (!full || window.confirm('«' + row.querySelector('summary b').textContent + '» حذف شود؟')) { row.remove(); touch(); }
        }
        if (b.matches('[data-add]')) {
            box = b.parentNode.querySelector('.stlh-sf-rows');
            var n = box.dataset.next++, t = document.createElement('div');
            t.innerHTML = b.parentNode.querySelector('template').innerHTML.replace(/__i__/g, n);
            row = t.firstElementChild; box.appendChild(row); when(row); touch();
            var f = row.querySelector('input[type=text]');
            if (f) { f.focus(); }
        }
        if (b.matches('[data-pick]')) {
            box = b.closest('.stlh-sf-img');
            pick(false, function (id, url) {
                box.querySelector('input').value = id;
                box.querySelector('.stlh-sf-pv').replaceChildren(img(url));
                box.querySelector('[data-unpick]').hidden = false; touch();
            });
        }
        if (b.matches('[data-unpick]')) { box = b.closest('.stlh-sf-img'); box.querySelector('input').value = ''; box.querySelector('.stlh-sf-pv').replaceChildren(); b.hidden = true; touch(); }
        if (b.matches('[data-shots]')) {
            pick(true, function (id, url) {
                var s = document.createElement('span'), x = document.createElement('button');
                s.className = 'stlh-sf-shot'; s.dataset.id = id; x.type = 'button'; x.textContent = '✕'; x.setAttribute('aria-label', 'برداشتن');
                s.append(img(url), x); form.querySelector('.stlh-sf-shots').append(s); shots();
            });
        }
        if (b.closest('.stlh-sf-shot')) { b.closest('.stlh-sf-shot').remove(); shots(); }
        if (b.dataset.confirm) { if (window.confirm(b.dataset.confirm)) { dirty = false; } else { e.preventDefault(); } }
    });

    function upload(input) {
        var box = input.closest('.stlh-sf-file'), bar = box.querySelector('progress'), msg = box.querySelector('.stlh-sf-msg'), file = input.files[0];
        if (!file) { return; }
        var row = box.closest('.stlh-sf-row'), mode = row.querySelector('[data-k=mode]:checked'), d = new FormData(), x = new XMLHttpRequest();
        d.append('action', 'stlh_soft_file'); d.append('_wpnonce', app.dataset.nonce); d.append('mode', mode ? mode.value : ''); d.append('file', file);
        function fail(t) { msg.textContent = t; msg.className = 'stlh-sf-msg is-err'; }
        bar.hidden = false; bar.value = 0; msg.textContent = ''; msg.className = 'stlh-sf-msg'; busy++;
        x.upload.onprogress = function (e) { if (e.lengthComputable) { bar.value = e.loaded / e.total * 100; } };
        x.onloadend = function () {
            busy--; bar.hidden = true; input.value = '';
            var j = null;
            try { j = JSON.parse(x.responseText); } catch (err) { /* پایین */ }
            if (!j || !j.success) { fail((j && j.data && j.data.msg) || 'فایل نرسید؛ اینترنت را ببینید و دوباره بزنید.'); return; }
            box.querySelector('input[type=hidden]').value = j.data.url;
            box.querySelector('[data-fname]').textContent = j.data.name;
            var size = row.querySelector('[name$="[size]"]');
            if (size) { size.value = j.data.size; }
            msg.textContent = 'رسید ✓ — «ذخیره» را بزنید'; touch();
        };
        x.open('POST', app.dataset.ajax); x.send(d);
    }

    form.addEventListener('submit', function (e) {
        if (busy) { e.preventDefault(); say('فایل هنوز در حال بارگذاری است.', 'err'); return; }
        if (!form.querySelector('[name=title]').value.trim()) { e.preventDefault(); say('نام را بنویسید.', 'err'); form.querySelector('[name=title]').focus(); return; }
        dirty = false; say('در حال ذخیره…');
    });
    // خانه‌ی نامعتبر داخلِ ردیفِ بسته دیده شود
    form.addEventListener('invalid', function (e) { var r = e.target.closest('.stlh-sf-row'); if (r) { r.open = true; } }, true);
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})(jQuery);
