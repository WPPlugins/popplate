(function () {
  'use strict';
  var box = document.getElementById('popplate_popup_box');
  if (!box) { return; }

  // Tabs inside the settings box.
  var tabs = box.querySelectorAll('.popplate-box-tab');
  var panels = box.querySelectorAll('.popplate-box-panel');
  Array.prototype.forEach.call(tabs, function (tab) {
    tab.addEventListener('click', function () {
      var key = tab.getAttribute('data-tab');
      Array.prototype.forEach.call(tabs, function (t) { t.classList.toggle('is-active', t === tab); t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
      Array.prototype.forEach.call(panels, function (p) { p.classList.toggle('is-active', p.getAttribute('data-panel') === key); });
    });
  });

  // Filter the page checklist as you type.
  var search = box.querySelector('.popplate-page-search');
  if (search) {
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      Array.prototype.forEach.call(box.querySelectorAll('.popplate-page-list label'), function (l) {
        l.style.display = !q || (l.getAttribute('data-title') || '').indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }

  // Suggest a link name from the title while the name is still empty.
  var title = document.getElementById('title'), name = document.getElementById('popplate-name');
  if (title && name && !name.value) {
    name.placeholder = '';
    title.addEventListener('input', function () {
      name.placeholder = title.value.toLowerCase().trim().replace(/\s+/g, '-').replace(/[^a-z0-9_-]+/g, '').replace(/-+/g, '-').slice(0, 40).replace(/^-+|-+$/g, '');
    });
  }
})();
