jQuery(function ($) {
  'use strict';

  var $wrap = $('#popplate-prev-wrap'),
      $content = $('#popplate-prev-content'),
      $close = $('#popplate-prev-close');

  function field(k) { return $('[data-k="' + k + '"]'); }
  function val(k, def) { var $e = field(k); return $e.length ? $e.val() : def; }
  function num(k, def) { var n = parseInt(val(k, def), 10); return isNaN(n) ? (def || 0) : n; }
  function checked(k, def) { var $e = field(k); return $e.length ? $e.is(':checked') : def; }

  function hexToRgba(hex, op) {
    hex = (hex || '#000000').replace('#', '');
    if (hex.length === 3) { hex = hex.split('').map(function (c) { return c + c; }).join(''); }
    var n = parseInt(hex, 16);
    return 'rgba(' + ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + (op / 100) + ')';
  }

  function pad(prefix) {
    return [0, 1, 2, 3].map(function (i) { return num(prefix + '_' + i, 0) + 'px'; }).join(' ');
  }

  function update() {
    var radius = num('radius', 12),
        size = num('close_size', 40),
        icon = num('close_icon', 18),
        off = 14,
        outside = true,
        shape = '50%',
        shadow = true;


    $wrap.css('background', hexToRgba(val('overlay', '#000000'), num('overlay_op', 60)));

    $content.css({
      borderRadius: radius + 'px',
      padding: pad('pad_d'),
      background: val('bg', '') || 'transparent',
      overflow: radius > 0 ? 'hidden' : 'visible',
      boxShadow: shadow ? '0 12px 40px rgba(0,0,0,.35)' : 'none'
    });

    $close.css({
      width: size + 'px',
      height: size + 'px',
      background: val('close_bg', '#ffffff'),
      color: val('close_color', '#000000'),
      borderRadius: shape,
      opacity: 1,
      top: (outside ? -off : off) + 'px',
      right: (outside ? -off : off) + 'px'
    });
    $close.find('svg').css({ width: icon + 'px', height: icon + 'px' });
  }

  $('.popplate-color').wpColorPicker({
    change: function (e, ui) {
      $(e.target).val(ui.color.toString());
      update();
    },
    clear: function () { setTimeout(update, 0); }
  });

  $(document).on('input change', '.popplate-in', update);

  $close.on('mouseenter', function () {
    $(this).css('opacity', 0.85);
  }).on('mouseleave', update);

  // ---- Tabs (all fields stay in one form, so Save works from any tab) ----
  var $wrapEl = $('.popplate-wrap'),
      $tabs = $('.popplate-tabs .nav-tab'),
      $panels = $('.popplate-panel'),
      $stage = $('#popplate-prev-stage');

  function showTab(key, focus) {
    if (!$tabs.filter('[data-tab="' + key + '"]').length) { key = String($tabs.first().attr('data-tab')); }
    $tabs.each(function () {
      var on = $(this).attr('data-tab') === key;
      $(this).toggleClass('nav-tab-active', on).attr({ 'aria-selected': on ? 'true' : 'false', tabindex: on ? '0' : '-1' });
    });
    $panels.each(function () {
      $(this).toggleClass('is-active', $(this).attr('data-panel') === key);
    });
    var showOn = ($stage.attr('data-show-on') || '').split(' ');
    $stage.toggle(showOn.indexOf(key) !== -1);
    try { window.localStorage.setItem('popplateTab', key); } catch (e) {}
    if (window.history && window.history.replaceState) { window.history.replaceState(null, '', '#tab-' + key); }
    if (focus) { $tabs.filter('[data-tab="' + key + '"]').trigger('focus'); }
  }

  $tabs.on('click', function (e) {
    e.preventDefault();
    showTab($(this).attr('data-tab'));
  });

  $tabs.on('keydown', function (e) {
    var i = $tabs.index(this), n = $tabs.length, next = null;
    if (e.key === 'ArrowRight') { next = (i + 1) % n; }
    if (e.key === 'ArrowLeft') { next = (i - 1 + n) % n; }
    if (e.key === 'Home') { next = 0; }
    if (e.key === 'End') { next = n - 1; }
    if (next !== null) {
      e.preventDefault();
      showTab($tabs.eq(next).attr('data-tab'), true);
    }
  });

  var fromHash = (window.location.hash.match(/^#tab-([a-z]+)$/) || [])[1], saved = null;
  try { saved = window.localStorage.getItem('popplateTab'); } catch (e) {}
  $wrapEl.addClass('popplate-js');
  showTab(fromHash || saved || 'box');

  update();
});
