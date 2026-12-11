/**
 * Repdoc VWB সহায়ক — shared field-filling helpers (Phase 3).
 *
 * Loaded before content-govt.js on dwavwb.gov.bd. All helpers set the value
 * the way a human would (native setter + input/change events) so the govt
 * page's own handlers (jQuery Validate, cascading geo dropdowns, MFS
 * checks) fire exactly as if the operator had typed.
 *
 * Nothing here touches OTP, captcha, or the submit button.
 */
(function () {
    'use strict';

    /** Set an input/textarea/select value + dispatch input/change events. */
    function setValue(el, value) {
        if (!el) return false;
        var proto = el.tagName === 'TEXTAREA'
            ? HTMLTextAreaElement.prototype
            : (el.tagName === 'SELECT' ? HTMLSelectElement.prototype : HTMLInputElement.prototype);
        var setter = Object.getOwnPropertyDescriptor(proto, 'value');
        if (setter && setter.set) setter.set.call(el, value);
        else el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
    }

    /** Set a checkbox to a boolean state (+ change event). */
    function setChecked(el, checked) {
        if (!el) return false;
        if (el.checked === !!checked) return true;
        var setter = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'checked');
        if (setter && setter.set) setter.set.call(el, !!checked);
        else el.checked = !!checked;
        el.dispatchEvent(new Event('change', { bubbles: true }));
        el.dispatchEvent(new Event('click', { bubbles: true }));
        return true;
    }

    /** Pick a radio in a group by name + value (+ change event). */
    function setRadio(name, value) {
        var radios = document.querySelectorAll('input[type="radio"][name="' + name + '"]');
        for (var i = 0; i < radios.length; i++) {
            if (radios[i].value === String(value)) {
                return setChecked(radios[i], true);
            }
        }
        return false;
    }

    /** Wait until an element matches a selector (polling). Returns the element or null. */
    function waitFor(selector, timeoutMs) {
        timeoutMs = timeoutMs || 10000;
        return new Promise(function (resolve) {
            var found = document.querySelector(selector);
            if (found) return resolve(found);
            var observer = new MutationObserver(function () {
                var el = document.querySelector(selector);
                if (el) { observer.disconnect(); clearTimeout(timer); resolve(el); }
            });
            observer.observe(document.documentElement, { childList: true, subtree: true });
            var timer = setTimeout(function () { observer.disconnect(); resolve(null); }, timeoutMs);
        });
    }

    /** Wait until a <select> contains an option with the wanted value. */
    function waitForOption(select, value, timeoutMs) {
        timeoutMs = timeoutMs || 10000;
        return new Promise(function (resolve) {
            if (!select) return resolve(false);
            function has() {
                for (var i = 0; i < select.options.length; i++) {
                    if (select.options[i].value === String(value)) return true;
                }
                return false;
            }
            if (has()) return resolve(true);
            var observer = new MutationObserver(function () {
                if (has()) { observer.disconnect(); clearTimeout(timer); resolve(true); }
            });
            observer.observe(select, { childList: true, subtree: true });
            var timer = setTimeout(function () { observer.disconnect(); resolve(has()); }, timeoutMs);
        });
    }

    /**
     * Set a cascading geo select: set the parent, wait for the child select
     * to gain the wanted option, then set the child. `chain` is an array of
     * {selector, value} in parent → child order.
     */
    async function setCascading(chain) {
        for (var i = 0; i < chain.length; i++) {
            var step = chain[i];
            var select = document.querySelector(step.selector);
            if (!select) return { ok: false, at: step.selector, reason: 'missing' };
            if (i > 0) {
                var ready = await waitForOption(select, step.value, 10000);
                if (!ready) return { ok: false, at: step.selector, reason: 'option-missing' };
            } else {
                var hasNow = false;
                for (var j = 0; j < select.options.length; j++) {
                    if (select.options[j].value === String(step.value)) { hasNow = true; break; }
                }
                if (!hasNow) return { ok: false, at: step.selector, reason: 'option-missing' };
            }
            setValue(select, String(step.value));
            // Give the page's change handler a tick to populate the child.
            await new Promise(function (r) { setTimeout(r, 300); });
        }
        return { ok: true };
    }

    /** Mark a field as extension-filled (helper.css highlight). */
    function highlight(el) {
        if (el && el.classList) el.classList.add('vwb-ext-filled');
    }

    window.VwbFill = {
        setValue: setValue,
        setChecked: setChecked,
        setRadio: setRadio,
        waitFor: waitFor,
        waitForOption: waitForOption,
        setCascading: setCascading,
        highlight: highlight,
    };
})();
