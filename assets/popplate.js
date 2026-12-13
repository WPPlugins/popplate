(function () {
  'use strict';
  var cfg = window.popplateConfig || {};
  var lastTrigger = null;
  var downOnBackdrop = false;
  var openedOnce = {};   // popup id => true once an "open" event was sent in this page view
  var autoTimer = null;
  var DAY = 86400000;

  function openPopup() {
    return document.querySelector('.popplate-popup.is-open');
  }

  // ---- Browser storage, never throws (private mode or blocked storage) ----
  function storeOf(kind) {
    try {
      var s = window[kind];
      var probe = '__popplate';
      s.setItem(probe, '1');
      s.removeItem(probe);
      return {
        get: function (k) { try { return s.getItem(k); } catch (e) { return null; } },
        set: function (k, v) { try { s.setItem(k, v); } catch (e) { /* ignore */ } }
      };
    } catch (e) {
      return null;
    }
  }

  // Should an auto-open popup show now? cfg: { name, freq: every|session|days, days }.
  function shouldAutoOpen(c, store, now) {
    if (c.freq === 'every' || !store) { return true; }
    var seen = store.get('popplate_seen_' + c.name);
    if (seen === null || seen === undefined) { return true; }
    if (c.freq === 'session') { return seen !== '1'; }
    var ts = parseInt(seen, 10);
    return isNaN(ts) || now - ts >= (parseInt(c.days, 10) || 7) * DAY;
  }

  function markSeen(p) {
    var name = nameOf(p), freq = p.getAttribute('data-freq');
    if (freq === 'session') {
      var ss = storeOf('sessionStorage');
      if (ss) { ss.set('popplate_seen_' + name, '1'); }
    } else if (freq === 'days') {
      var ls = storeOf('localStorage');
      if (ls) { ls.set('popplate_seen_' + name, String(Date.now())); }
    }
  }

  // ---- Analytics events (no cookies, nothing personal) ----
  function send(p, type, source) {
    if (!cfg.rest || !cfg.stats) { return; }
    var body = JSON.stringify({
      popup: parseInt(p.getAttribute('data-popup-id'), 10) || 0,
      type: type,
      source: String(source || '').slice(0, 100)
    });
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(cfg.rest, body)) { return; }
    } catch (e) { /* fall through */ }
    try {
      window.fetch(cfg.rest, { method: 'POST', body: body, keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'text/plain;charset=UTF-8' } });
    } catch (e) { /* stats are best effort */ }
  }

  function sourceOf(trigger, source) {
    if (source) { return source; }
    if (!trigger) { return 'url'; }
    var text = (trigger.textContent || trigger.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim().slice(0, 60);
    return (cfg.page ? cfg.page + ': ' : '') + (text || 'link');
  }

  // ---- Form-send detection inside an open popup ----
  function watchSends(p) {
    if (p.__popplateWatched) { return; }
    p.__popplateWatched = true;
    var done = function () {
      if (!p.classList.contains('is-open') || p.__popplateSent) { return; }
      p.__popplateSent = true;
      send(p, 'sent', p.__popplateSource);
      if (p.getAttribute('data-close-send') === '1') {
        setTimeout(function () { if (p.classList.contains('is-open')) { closeAll(); } }, 3000);
      }
    };
    // MetForm keeps a hidden success message in every form and shows it after a
    // successful send by switching its wrapper's data-show from "0" to "1".
    if (window.MutationObserver) {
      var shown = function () { return !!p.querySelector('[data-show="1"] .mf-success-icon'); };
      var wasShown = shown();
      new MutationObserver(function () {
        var now = shown();
        if (now && !wasShown) { done(); }
        wasShown = now;
      }).observe(p, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-show'] });
    }
    // Contact Form 7.
    p.addEventListener('wpcf7mailsent', done);
    // WPForms (jQuery event).
    if (window.jQuery) {
      window.jQuery(p).on('wpformsAjaxSubmitSuccess', done);
    }
  }

  function nameOf(p) {
    return p.id.replace(/^popup-/, '');
  }

  function closeAll() {
    var open = document.querySelectorAll('.popplate-popup.is-open');
    if (!open.length) { return; }
    Array.prototype.forEach.call(open, function (p) { p.classList.remove('is-open'); });
    document.body.classList.remove('popplate-lock');
    if (lastTrigger && typeof lastTrigger.focus === 'function') { lastTrigger.focus(); }
    lastTrigger = null;
  }

  // Open by element id ("popup-name", any case). source: 'auto', 'url' or empty for a click.
  function openById(id, trigger, source) {
    if (!id) { return false; }
    try { id = decodeURIComponent(id); } catch (err) { /* keep id as it is */ }
    var p = document.getElementById(String(id).toLowerCase());
    if (!p || !p.classList.contains('popplate-popup')) { return false; }
    if (autoTimer) { clearTimeout(autoTimer); autoTimer = null; }
    closeAll();
    lastTrigger = trigger || null;
    p.__popplateSent = false;
    p.__popplateSource = sourceOf(trigger, source); // a later form send is credited to the same button
    p.classList.add('is-open');
    document.body.classList.add('popplate-lock');
    p.focus();
    watchSends(p);
    var key = p.getAttribute('data-popup-id');
    if (!openedOnce[key]) {
      openedOnce[key] = true;
      send(p, 'open', p.__popplateSource);
    }
    // Sliders, galleries and entrance animations inside the template measure
    // themselves on resize/scroll; they could not do that while hidden.
    try {
      window.dispatchEvent(new Event('resize'));
      window.dispatchEvent(new Event('scroll'));
    } catch (err) { /* very old browsers */ }
    return true;
  }

  // Popup id from a link: "#popup-x", or a full URL to this same page ending in "#popup-x".
  function idFromLink(link) {
    var href = link.getAttribute('href') || '';
    var hash = href.indexOf('#');
    if (hash === -1) { return ''; }
    if (hash > 0) {
      var here = window.location.href.split('#')[0];
      if (link.href.split('#')[0] !== here) { return ''; }
    }
    return href.slice(hash + 1);
  }

  document.addEventListener('mousedown', function (e) {
    downOnBackdrop = !!(e.target && e.target.classList && e.target.classList.contains('popplate-popup'));
  }, true);

  document.addEventListener('click', function (e) {
    var target = e.target;
    if (!target || !target.closest) { return; }

    if (target.closest('.popplate-close')) {
      closeAll();
      return;
    }

    if (target.classList.contains('popplate-popup')) {
      // Only close when the press also started on the backdrop, so selecting
      // text in a form field and releasing outside does not close the popup.
      if (downOnBackdrop && target.getAttribute('data-backdrop') === '1') { closeAll(); }
      return;
    }

    var link = target.closest('a[href*="#"]');
    if (link && openById(idFromLink(link), link)) {
      e.preventDefault();
      e.stopPropagation();
      return;
    }

    // CSS class trigger such as popplate-open-general
    var sel = '[class*="popplate-open-"]', re = /popplate-open-([A-Za-z0-9_-]+)/;
    var el = target.closest(sel);
    if (el) {
      var m = (el.getAttribute('class') || '').match(re);
      if (m && openById('popup-' + m[1], el)) {
        e.preventDefault();
        e.stopPropagation();
      }
    }
  }, true);

  document.addEventListener('keydown', function (e) {
    var p = openPopup();
    if (!p) { return; }

    if (e.key === 'Escape' || e.key === 'Esc') {
      if (p.getAttribute('data-esc') === '1') { closeAll(); }
      return;
    }

    // Keep keyboard focus inside the open popup.
    if (e.key === 'Tab') {
      var items = Array.prototype.filter.call(
        p.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),iframe,[tabindex]:not([tabindex="-1"]),[contenteditable="true"]'),
        function (n) { return n.offsetWidth || n.offsetHeight || n.getClientRects().length; }
      );
      if (!items.length) { e.preventDefault(); p.focus(); return; }
      var first = items[0], last = items[items.length - 1];
      if (e.shiftKey && (document.activeElement === first || document.activeElement === p)) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  // Open from the page URL, e.g. /contact/#popup-general, and when the hash changes later.
  function fromHash() {
    return !!window.location.hash && openById(window.location.hash.slice(1), null, 'url');
  }
  window.addEventListener('hashchange', fromHash);

  // At most one popup opens by itself per page view: the first one allowed right now.
  function scheduleAuto() {
    var list = document.querySelectorAll('.popplate-popup[data-trigger="load"]');
    var now = Date.now();
    for (var i = 0; i < list.length; i++) {
      var p = list[i];
      var c = { name: nameOf(p), freq: p.getAttribute('data-freq'), days: p.getAttribute('data-days') };
      var store = c.freq === 'session' ? storeOf('sessionStorage') : storeOf('localStorage');
      if (!shouldAutoOpen(c, store, now)) { continue; }
      var delay = Math.max(0, parseInt(p.getAttribute('data-delay'), 10) || 0) * 1000;
      autoTimer = setTimeout(function () {
        autoTimer = null;
        if (openPopup()) { return; }   // never open over another popup
        if (openById(p.id, null, 'auto')) { markSeen(p); }
      }, delay);
      return;
    }
  }

  function start() {
    if (autoTimer) { clearTimeout(autoTimer); autoTimer = null; }
    if (!fromHash()) { scheduleAuto(); }
  }

  window.Popplate = {
    open: function (name, trigger, source) { return openById('popup-' + name, trigger || null, source); },
    close: closeAll,
    shouldAutoOpen: shouldAutoOpen,
    start: start
  };

  start();
})();
