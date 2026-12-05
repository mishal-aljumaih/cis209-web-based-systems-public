/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Presentation / Client-Side Logic
 * Description: Delegated event handling so pages need no inline onclick/onchange/onsubmit/onerror
 *              (required by the strict Content-Security-Policy).
 *
 * Markup contract:
 *   data-action="fn"          click  -> calls window.fn (or a built-in below)
 *   data-change="fn"          change -> same, for inputs/selects
 *   data-args='[1,"x"]'       JSON array passed as arguments
 *   data-pass-value           pass the element's value as the only argument
 *   data-target="id"          used by the built-ins show/hide/toggleDisplay
 *   data-href="url"           used by navigate
 *   data-confirm="message"    on <form>: ask before submitting
 *   data-fallback-src="url"   on <img>: replacement when the image fails to load
 *   data-hide-on-error        on <img>: hide when the image fails to load
 */
(function () {
    'use strict';

    function byId(id) { return document.getElementById(id); }

    var builtIns = {
        submitForm: function (el) { if (el.form) { el.form.submit(); } },
        print: function () { window.print(); },
        navigate: function (el) { if (el.dataset.href) { window.location.href = el.dataset.href; } },
        show: function (el) { var t = byId(el.dataset.target); if (t) { t.style.display = el.dataset.display || 'block'; } },
        hide: function (el) { var t = byId(el.dataset.target); if (t) { t.style.display = 'none'; } },
        toggleDisplay: function (el) {
            var t = byId(el.dataset.target);
            if (t) { t.style.display = t.style.display === 'none' ? (el.dataset.display || 'block') : 'none'; }
        },
        copyText: function (el) {
            if (navigator.clipboard) { navigator.clipboard.writeText(el.dataset.text || ''); }
            if (el.dataset.done) { el.textContent = el.dataset.done; }
        },
        // Checkout delivery switch: data-block / data-flex = ids to show, data-hide = ids to hide (comma list)
        layoutToggle: function (el) {
            (el.dataset.hide || '').split(',').forEach(function (id) { var t = byId(id.trim()); if (t) { t.style.display = 'none'; } });
            if (el.dataset.block) { var b = byId(el.dataset.block); if (b) { b.style.display = 'block'; } }
            if (el.dataset.flex) { var f = byId(el.dataset.flex); if (f) { f.style.display = 'flex'; } }
        },
        editProductRow: function (el) {
            var row = el.closest('tr');
            if (row && typeof window.editProduct === 'function') { window.editProduct(row.dataset.product); }
        }
    };

    function run(name, el) {
        var fn = builtIns[name] || window[name];
        if (typeof fn !== 'function') { return; }
        var args = [];
        if (el.hasAttribute('data-pass-value')) {
            args = [el.value];
        } else if (el.dataset.args) {
            try { args = JSON.parse(el.dataset.args); } catch (err) { args = []; }
        }
        fn.apply(builtIns[name] ? null : window, builtIns[name] ? [el] : args);
    }

    document.addEventListener('click', function (ev) {
        var el = ev.target.closest ? ev.target.closest('[data-action]') : null;
        if (el) { run(el.dataset.action, el); }
    });

    document.addEventListener('change', function (ev) {
        var el = ev.target.closest ? ev.target.closest('[data-change]') : null;
        if (el) { run(el.dataset.change, el); }
    });

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            ev.preventDefault();
        }
    });

    function applyImageFallback(img) {
        if (img.dataset.fallbackSrc && img.src !== img.dataset.fallbackSrc) {
            img.src = img.dataset.fallbackSrc;
            img.removeAttribute('data-fallback-src');
        } else if (img.hasAttribute('data-hide-on-error')) {
            img.style.display = 'none';
        }
    }

    // error events do not bubble, so listen in the capture phase
    document.addEventListener('error', function (ev) {
        var img = ev.target;
        if (img && img.tagName === 'IMG') { applyImageFallback(img); }
    }, true);

    // images that already failed before this script loaded
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('img[data-fallback-src], img[data-hide-on-error]').forEach(function (img) {
            if (img.complete && img.naturalWidth === 0) { applyImageFallback(img); }
        });
    });
})();
