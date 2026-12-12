/**
 * Repdoc VWB সহায়ক — background service worker (Phase 3, plan §7).
 *
 * Holds the extension version, opens the govt form tab, holds the pending
 * direct-apply handoff in chrome.storage.session, and forwards the govt
 * result back to the Repdoc tab.
 *
 * Runtime messages (from content scripts):
 *   {type:'vwb:get-version'} → {version}
 *   {type:'vwb:open-govt-form', id, repdocOrigin, application, fee}
 *       → stores {id, repdocOrigin, application, fee, tabId, startedAt} in
 *         chrome.storage.session, opens the govt form tab.
 *         → {ok:true, tabId} / {ok:false, error}
 *   {type:'vwb:submit-result', id, govt_application_no}
 *       → forwards {type:'vwb:submitted', ...} to the Repdoc tab that
 *         started the flow, clears the pending handoff, logs the result.
 *   {type:'vwb:cancel-direct-apply', id}
 *       → clears the pending handoff for that id.
 *
 * Logs contain only {id, ok, error, at} — never NID, name, mobile, or any
 * applicant field. The pending handoff is session storage only: cleared
 * on completion, cancel, govt-tab close, or browser restart.
 */
(function () {
    'use strict';

    var GOVT_FORM_URL = 'https://dwavwb.gov.bd/vwb/applicant/vgd/form';
    var PENDING_KEY = 'vwb_pending_direct_apply';

    function logResult(entry) {
        // Minimal audit log (no personal data): id + outcome + time.
        var safe = { id: entry.id, ok: !!entry.ok, error: entry.error || null, at: new Date().toISOString() };
        chrome.storage.session.get(['vwb_direct_apply_log'], function (res) {
            var log = Array.isArray(res.vwb_direct_apply_log) ? res.vwb_direct_apply_log : [];
            log.push(safe);
            if (log.length > 50) log = log.slice(-50);
            chrome.storage.session.set({ vwb_direct_apply_log: log });
        });
    }

    function clearPending(id) {
        chrome.storage.session.get([PENDING_KEY], function (res) {
            var p = res[PENDING_KEY];
            if (p && (!id || p.id === id)) {
                chrome.storage.session.remove([PENDING_KEY]);
            }
        });
    }

    chrome.runtime.onMessage.addListener(function (msg, sender, sendResponse) {
        if (!msg || typeof msg.type !== 'string') return false;

        if (msg.type === 'vwb:get-version') {
            sendResponse({ version: chrome.runtime.getManifest().version });
            return false;
        }

        if (msg.type === 'vwb:open-govt-form') {
            var id = parseInt(msg.id, 10);
            if (!id || id <= 0 || !msg.application || typeof msg.application !== 'object') {
                sendResponse({ ok: false, error: 'আবেদনের তথ্য পাওয়া যায়নি।' });
                return false;
            }
            chrome.tabs.create({ url: GOVT_FORM_URL }, function (tab) {
                if (chrome.runtime.lastError || !tab || !tab.id) {
                    sendResponse({ ok: false, error: 'সরকারি ফরমের ট্যাব খোলা যায়নি।' });
                    return;
                }
                var pending = {
                    id: id,
                    repdocOrigin: msg.repdocOrigin || 'https://tools.repdoc.xyz',
                    repdocTabId: sender.tab ? sender.tab.id : null,
                    govtTabId: tab.id,
                    application: msg.application,
                    // Applicable fee for the acting user (0 = admin exempt).
                    fee: (typeof msg.fee === 'number') ? msg.fee : 5,
                    startedAt: Date.now(),
                };
                var obj = {};
                obj[PENDING_KEY] = pending;
                chrome.storage.session.set(obj, function () {
                    sendResponse({ ok: true, tabId: tab.id });
                });
            });
            return true; // async sendResponse
        }

        if (msg.type === 'vwb:submit-result') {
            var gid = parseInt(msg.id, 10);
            var govtNo = String(msg.govt_application_no || '').trim();
            if (!gid || !govtNo) {
                sendResponse({ ok: false, error: 'সরকারি আবেদন নম্বর পাওয়া যায়নি।' });
                return false;
            }
            chrome.storage.session.get([PENDING_KEY], function (res) {
                var p = res[PENDING_KEY];
                var repdocTabId = p && p.id === gid ? p.repdocTabId : null;
                clearPending(gid);
                logResult({ id: gid, ok: true });
                if (repdocTabId) {
                    chrome.tabs.sendMessage(repdocTabId, { type: 'vwb:submitted', id: gid, govt_application_no: govtNo }, function () {
                        if (chrome.runtime.lastError) {
                            // Repdoc tab closed or navigated away: store the
                            // result so the next tools/vwb page picks it up.
                            var obj = {};
                            obj['vwb_submitted_pending'] = { id: gid, govt_application_no: govtNo, at: Date.now() };
                            chrome.storage.session.set(obj, function () {
                                sendResponse({ ok: false, error: 'repdoc_tab_unreachable' });
                            });
                        } else {
                            sendResponse({ ok: true });
                        }
                    });
                } else {
                    var obj2 = {};
                    obj2['vwb_submitted_pending'] = { id: gid, govt_application_no: govtNo, at: Date.now() };
                    chrome.storage.session.set(obj2, function () {
                        sendResponse({ ok: false, error: 'repdoc_tab_unreachable' });
                    });
                }
            });
            return true;
        }

        if (msg.type === 'vwb:cancel-direct-apply') {
            clearPending(parseInt(msg.id, 10) || null);
            logResult({ id: parseInt(msg.id, 10) || 0, ok: false, error: 'cancelled' });
            sendResponse({ ok: true });
            return false;
        }

        return false;
    });

    // If the govt tab is closed before completion, the flow is cancelled:
    // status stays pending, no fee is deducted, the handoff is cleared.
    chrome.tabs.onRemoved.addListener(function (tabId) {
        chrome.storage.session.get([PENDING_KEY], function (res) {
            var p = res[PENDING_KEY];
            if (p && p.govtTabId === tabId) {
                clearPending(p.id);
                logResult({ id: p.id, ok: false, error: 'govt_tab_closed' });
            }
        });
    });
})();
