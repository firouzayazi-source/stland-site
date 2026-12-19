// انتخابِ تصویر از کتابخانه — با «on» روی سند تا کادرهای تازه‌ی فهرستِ بنرها هم کار کنند
jQuery(function ($) {
    var frame, box;
    $(document).on('click', '.stlh-media .stlh-pick', function (e) {
        e.preventDefault();
        box = $(this).closest('.stlh-media');
        if (!frame) {
            frame = wp.media({ title: 'انتخاب تصویر', library: { type: 'image' }, multiple: false, button: { text: 'انتخاب' } });
            frame.on('select', function () {
                var a = frame.state().get('selection').first().toJSON();
                var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
                box.find('input[type=hidden]').first().val(a.id).trigger('change');
                box.find('.stlh-prev').empty().append($('<img>', { src: url, css: { maxWidth: '320px', height: 'auto', borderRadius: '8px' } }));
            });
        }
        frame.open();
    });
    $(document).on('click', '.stlh-media .stlh-clear', function (e) {
        e.preventDefault();
        var b = $(this).closest('.stlh-media');
        b.find('input[type=hidden]').first().val('0').trigger('change');
        b.find('.stlh-prev').empty();
    });
});

// بنرها: کشیدن، افزودن، حذف؛ نامِ فیلدها بعد از هر تغییر از نو شماره می‌خورد
jQuery(function ($) {
    $('.stlh-slides').each(function () {
        var list = $(this), base = list.data('base'), cell = list.closest('td'), tpl = cell.find('.stlh-slide-tpl').get(0);
        function renumber() {
            list.children('li').each(function (i) {
                $(this).find('[data-f]').each(function () {
                    $(this).attr('name', base + '[' + i + '][' + $(this).data('f') + ']');
                });
            });
        }
        list.sortable({ handle: '.stlh-grip', axis: 'y', update: renumber });
        list.on('click', '.stlh-slide-del', function () { $(this).closest('li').remove(); renumber(); });
        cell.on('click', '.stlh-slide-add', function () { list.append($(document.importNode(tpl.content, true)).children('li')); renumber(); });
        renumber();
    });
});

// ترتیبِ بخش‌ها: کشیدن و رها کردن + تیک → فیلدِ مخفیِ order (یک کلید در هر خط)
jQuery(function ($) {
    $('.stlh-sections').each(function () {
        var list = $(this), input = list.siblings('input[type=hidden]');
        function sync() {
            input.val(list.children('li').filter(function () {
                return $(this).find('input[type=checkbox]').is(':checked');
            }).map(function () { return $(this).data('key'); }).get().join('\n'));
        }
        list.sortable({ handle: '.stlh-grip', axis: 'y', update: sync });
        list.on('change', 'input[type=checkbox]', sync);
        sync();
    });
});

// ردیف‌های محصول: کشیدن، افزودن، حذف. نامِ فیلدها بعد از هر جابه‌جایی از نو
// شماره می‌خورد تا ترتیبِ ذخیره‌شده همان ترتیبِ روی صفحه باشد. «touched» فقط
// وقتی پر می‌شود که واقعاً دستی به ردیف‌ها خورده؛ وگرنه حالتِ خودکار می‌ماند.
jQuery(function ($) {
    $('.stlh-lines').each(function () {
        var list = $(this), cell = list.closest('td'), touched = cell.find('.stlh-lines-touched');
        var tpl = cell.find('.stlh-line-tpl').get(0);
        var base = touched.attr('name').replace('[lines_touched]', '[lines]');
        function renumber() {
            list.children('li').each(function (i) {
                $(this).find('[data-f]').each(function () {
                    $(this).attr('name', base + '[' + i + '][' + $(this).data('f') + ']');
                });
            });
        }
        function touch() {
            touched.val('1');
            renumber();
        }
        list.sortable({ handle: '.stlh-grip', axis: 'y', update: touch });
        list.on('change input', '[data-f]', function () {
            touched.val('1');
            $(this).closest('li').find('.stlh-line-info').text('بعد از ذخیره به‌روز می‌شود');
        });
        list.on('click', '.stlh-line-del', function () {
            $(this).closest('li').remove();
            touch();
        });
        cell.on('click', '.stlh-line-add', function () {
            var li = $(document.importNode(tpl.content, true)).children('li');
            list.append(li);
            touch();
            li.find('select[data-f=cat]').trigger('focus');
        });
        cell.on('click', '.stlh-line-reset', function (e) {
            if (!window.confirm('ردیف‌ها دوباره خودکار از درختِ دسته‌ها ساخته شوند؟ چیدمانِ فعلی پاک می‌شود.')) {
                e.preventDefault();
            }
        });
        renumber();
    });
});

// ▲▼ کنارِ هر آیتمِ فهرست‌های قابل‌کشیدن (ترتیبِ بخش‌ها، ردیف‌ها، بنرها): روی گوشی و صفحه‌ی لمسی کشیدن سخت است
jQuery(function ($) {
    function arrows(li) {
        if (li.children('.stlh-mv').length) { return; }
        var box = $('<span class="stlh-mv" style="display:inline-flex;flex-direction:column;gap:2px"></span>')
            .append('<button type="button" class="button button-small" data-d="-1" title="بالاتر" aria-label="بالاتر">▲</button>')
            .append('<button type="button" class="button button-small" data-d="1" title="پایین‌تر" aria-label="پایین‌تر">▼</button>');
        var grip = li.children('.stlh-grip').first();
        if (grip.length) { grip.after(box); } else { li.prepend(box); }
    }
    $('.stlh-sections, .stlh-slides, .stlh-lines').each(function () {
        var list = $(this);
        list.children('li').each(function () { arrows($(this)); });
        new MutationObserver(function () { list.children('li').each(function () { arrows($(this)); }); })
            .observe(this, { childList: true });
        list.on('click', '.stlh-mv button', function (e) {
            e.preventDefault();
            var li = $(this).closest('li'), d = parseInt($(this).data('d'), 10);
            if (d < 0 && li.prev('li').length) { li.insertBefore(li.prev('li')); }
            else if (d > 0 && li.next('li').length) { li.insertAfter(li.next('li')); }
            else { return; }
            var upd = list.sortable('option', 'update');
            if (typeof upd === 'function') { upd.call(list[0], null, { item: li }); }
        });
    });
});
