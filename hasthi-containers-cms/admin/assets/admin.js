/* Hasthi CMS – admin scripts */
(function () {
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var csrf = function () { var i = $('input[name=csrf]'); return i ? i.value : ''; };

  // Mobile sidebar
  var tg = $('#sideToggle');
  if (tg) tg.addEventListener('click', function () { document.body.classList.toggle('side-open'); });

  // Check all
  $$('.js-check-all').forEach(function (c) {
    c.addEventListener('change', function () { $$('input[name="ids[]"]', c.closest('form')).forEach(function (x) { x.checked = c.checked; }); });
  });

  // Drag & drop reorder for table rows (saves automatically)
  $$('.js-sortable').forEach(function (tb) {
    var drag = null;
    $$('tr', tb).forEach(function (tr) {
      var h = $('.drag', tr);
      if (h) { h.addEventListener('mousedown', function () { tr.draggable = true; }); h.addEventListener('touchstart', function () { tr.draggable = true; }, { passive: true }); }
      tr.addEventListener('dragstart', function (e) { drag = tr; tr.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; });
      tr.addEventListener('dragend', function () {
        tr.classList.remove('dragging'); tr.draggable = false; drag = null;
        var fd = new FormData(); fd.append('csrf', csrf()); fd.append('action', 'reorder');
        $$('tr', tb).forEach(function (r) { fd.append('order[]', r.getAttribute('data-id')); });
        fetch(tb.getAttribute('data-url'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function () { toast('Order saved'); });
      });
      tr.addEventListener('dragover', function (e) {
        if (!drag || drag === tr) return; e.preventDefault();
        var r = tr.getBoundingClientRect();
        tb.insertBefore(drag, (e.clientY - r.top) > r.height / 2 ? tr.nextSibling : tr);
      });
    });
  });

  // Drag & drop reorder for media tiles (saved with the form)
  $$('.js-sortable-grid').forEach(function (g) {
    var drag = null;
    $$('.media-tile', g).forEach(function (t) {
      t.addEventListener('dragstart', function (e) { if (e.target.closest('input')) return; drag = t; t.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; });
      t.addEventListener('dragend', function () { t.classList.remove('dragging'); drag = null; });
      t.addEventListener('dragover', function (e) {
        if (!drag || drag === t) return; e.preventDefault();
        var r = t.getBoundingClientRect();
        g.insertBefore(drag, (e.clientX - r.left) > r.width / 2 ? t.nextSibling : t);
      });
    });
  });

  // Delete a single media tile
  $$('.js-del-one').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!confirm('Delete this item?')) return;
      var f = b.closest('form'), i = document.createElement('input');
      i.type = 'hidden'; i.name = 'del_one'; i.value = b.getAttribute('data-id');
      f.appendChild(i); f.submit();
    });
  });

  // Image field preview
  $$('.js-img-file').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files[0], box = inp.closest('.image-input'), prev = $('.img-prev', box);
      if (!f) return;
      prev.innerHTML = '<img alt="">'; $('img', prev).src = URL.createObjectURL(f);
      inp.closest('.upload-btn').classList.add('chosen');
    });
  });

  // Colour fields
  $$('.color-row input[type=color]').forEach(function (c) { c.addEventListener('input', function () { c.nextElementSibling.textContent = c.value; }); });

  // Settings tabs
  var tf = $('.js-tabs-form');
  if (tf) {
    var tabs = $$('.tabs a[data-tab]', tf), ti = $('.js-tab-input', tf);
    var showTab = function (k) {
      if (!$('#tab-' + k)) k = tabs[0].getAttribute('data-tab');
      tabs.forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-tab') === k); });
      $$('.tab-panel', tf).forEach(function (p) { p.hidden = p.id !== 'tab-' + k; });
      ti.value = k;
    };
    tabs.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); showTab(a.getAttribute('data-tab')); history.replaceState(null, '', '#' + a.getAttribute('data-tab')); }); });
    showTab(location.hash.replace('#', ''));
  }

  // Icon fields + picker
  var ICONS = ('fa-solid fa-house|fa-solid fa-boxes-stacked|fa-solid fa-box|fa-solid fa-box-open|fa-solid fa-warehouse|fa-solid fa-building|fa-regular fa-building|fa-solid fa-city|fa-solid fa-store|fa-solid fa-shop|fa-solid fa-mug-hot|fa-solid fa-utensils|fa-solid fa-bed|fa-solid fa-couch|fa-solid fa-door-open|fa-solid fa-umbrella-beach|fa-solid fa-tree|fa-solid fa-leaf|fa-solid fa-seedling|fa-solid fa-recycle|fa-solid fa-solar-panel|fa-solid fa-sun|fa-regular fa-sun|fa-solid fa-snowflake|fa-solid fa-fan|fa-solid fa-plug|fa-solid fa-bolt|fa-solid fa-lightbulb|fa-regular fa-lightbulb|fa-solid fa-faucet|fa-solid fa-shower|fa-solid fa-toilet|fa-solid fa-truck|fa-solid fa-truck-fast|fa-solid fa-truck-moving|fa-solid fa-truck-ramp-box|fa-solid fa-dolly|fa-solid fa-ship|fa-solid fa-anchor|fa-solid fa-crane|fa-solid fa-helmet-safety|fa-solid fa-hard-hat|fa-solid fa-trowel|fa-solid fa-trowel-bricks|fa-solid fa-hammer|fa-solid fa-screwdriver-wrench|fa-solid fa-wrench|fa-solid fa-toolbox|fa-solid fa-gears|fa-solid fa-gear|fa-solid fa-pen-ruler|fa-solid fa-ruler-combined|fa-solid fa-compass-drafting|fa-solid fa-pencil|fa-regular fa-pen-to-square|fa-solid fa-paint-roller|fa-solid fa-brush|fa-solid fa-palette|fa-solid fa-key|fa-solid fa-lock|fa-solid fa-shield-halved|fa-solid fa-shield|fa-solid fa-user-shield|fa-solid fa-users|fa-solid fa-user|fa-regular fa-user|fa-solid fa-user-tie|fa-solid fa-people-group|fa-solid fa-handshake|fa-regular fa-handshake|fa-solid fa-briefcase|fa-solid fa-chart-line|fa-solid fa-chart-simple|fa-solid fa-coins|fa-solid fa-money-bill-wave|fa-solid fa-tags|fa-solid fa-tag|fa-solid fa-percent|fa-solid fa-award|fa-solid fa-medal|fa-solid fa-trophy|fa-solid fa-star|fa-regular fa-star|fa-solid fa-thumbs-up|fa-regular fa-thumbs-up|fa-solid fa-heart|fa-regular fa-heart|fa-solid fa-check|fa-solid fa-circle-check|fa-regular fa-circle-check|fa-solid fa-square-check|fa-regular fa-square-check|fa-solid fa-clock|fa-regular fa-clock|fa-regular fa-calendar|fa-solid fa-calendar-check|fa-solid fa-stopwatch|fa-solid fa-hourglass-half|fa-solid fa-phone|fa-solid fa-mobile-screen|fa-regular fa-envelope|fa-solid fa-envelope|fa-regular fa-paper-plane|fa-regular fa-comment|fa-regular fa-comments|fa-solid fa-headset|fa-solid fa-location-dot|fa-solid fa-map-location-dot|fa-solid fa-map|fa-regular fa-map|fa-solid fa-route|fa-solid fa-globe|fa-solid fa-earth-asia|fa-solid fa-camera|fa-regular fa-image|fa-regular fa-images|fa-solid fa-video|fa-solid fa-film|fa-solid fa-play|fa-regular fa-circle-play|fa-solid fa-music|fa-solid fa-wifi|fa-solid fa-car|fa-solid fa-motorcycle|fa-solid fa-plane|fa-solid fa-hotel|fa-solid fa-campground|fa-solid fa-mountain-sun|fa-solid fa-water|fa-solid fa-fire|fa-solid fa-temperature-half|fa-solid fa-cube|fa-solid fa-cubes|fa-solid fa-layer-group|fa-solid fa-shapes|fa-solid fa-list-check|fa-solid fa-list-ol|fa-solid fa-clipboard-check|fa-regular fa-clipboard|fa-regular fa-file-lines|fa-solid fa-file-invoice|fa-solid fa-file-contract|fa-solid fa-rocket|fa-solid fa-arrow-right|fa-solid fa-circle-info|fa-regular fa-circle-question|fa-solid fa-gauge-high|fa-solid fa-hand-holding-dollar|fa-solid fa-scale-balanced|fa-solid fa-infinity|' +
    'fa-brands fa-facebook-f|fa-brands fa-facebook|fa-brands fa-instagram|fa-brands fa-youtube|fa-brands fa-tiktok|fa-brands fa-whatsapp|fa-brands fa-linkedin-in|fa-brands fa-x-twitter|fa-brands fa-twitter|fa-brands fa-pinterest-p|fa-brands fa-telegram|fa-brands fa-viber|fa-brands fa-snapchat|fa-brands fa-threads|fa-brands fa-google|fa-brands fa-skype|fa-brands fa-behance|fa-brands fa-dribbble|fa-brands fa-tripadvisor|fa-brands fa-airbnb|fa-brands fa-messenger').split('|');
  var modal = $('#iconModal'), grid = $('#iconGrid'), search = $('#iconSearch'), target = null;
  var setIcon = function (inp, cls) { inp.value = cls; inp.dispatchEvent(new Event('input')); };
  $$('.icon-input input').forEach(function (inp) {
    inp.addEventListener('input', function () { $('.icon-prev', inp.parentNode).innerHTML = inp.value.trim() ? '<i class="ic ' + inp.value.replace(/[^a-z0-9 _-]/gi, '') + '"></i>' : ''; });
  });
  var renderIcons = function (q) {
    q = (q || '').toLowerCase().trim();
    grid.innerHTML = '';
    ICONS.filter(function (c) { return !q || c.indexOf(q) > -1; }).forEach(function (c) {
      var b = document.createElement('button'); b.type = 'button'; b.title = c;
      b.innerHTML = '<i class="' + c + '"></i><span>' + c.replace(/fa-(solid|regular|brands) fa-/, '') + '</span>';
      b.addEventListener('click', function () { if (target) setIcon(target, c); modal.hidden = true; });
      grid.appendChild(b);
    });
  };
  $$('.js-icon-pick').forEach(function (b) {
    b.addEventListener('click', function () { target = $('input', b.parentNode); modal.hidden = false; search.value = ''; renderIcons(''); search.focus(); });
  });
  if (modal) {
    search.addEventListener('input', function () { renderIcons(search.value); });
    modal.addEventListener('click', function (e) { if (e.target === modal || e.target.hasAttribute('data-close')) modal.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.hidden = true; });
  }

  // Toast
  function toast(msg) {
    var t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; document.body.appendChild(t);
    setTimeout(function () { t.classList.add('show'); }, 10);
    setTimeout(function () { t.classList.remove('show'); setTimeout(function () { t.remove(); }, 300); }, 1800);
  }

  // ---------- Project media uploader ----------
  var form = $('.js-upload-form');
  if (!form) return;
  var input = $('#mediaInput'), dz = $('#dropzone'), pending = $('#pending');
  var files = [];
  var maxFile = +form.getAttribute('data-max-file'), maxPost = +form.getAttribute('data-max-post'), maxCount = +form.getAttribute('data-max-count');
  var fmt = function (b) { var u = ['B', 'KB', 'MB', 'GB'], i = 0; while (b >= 1024 && i < 3) { b /= 1024; i++; } return b.toFixed(i ? 1 : 0) + ' ' + u[i]; };

  var renderPending = function () {
    pending.innerHTML = '';
    if (!files.length) return;
    var head = document.createElement('div'); head.className = 'pending-head';
    var total = files.reduce(function (s, f) { return s + f.size; }, 0);
    head.innerHTML = '<b>' + files.length + ' file(s) ready to upload</b> <span>' + fmt(total) + '</span> <button type="button" class="link-btn">Clear all</button>';
    $('button', head).addEventListener('click', function () { files = []; renderPending(); });
    pending.appendChild(head);
    var list = document.createElement('div'); list.className = 'pending-grid';
    files.forEach(function (f, i) {
      var d = document.createElement('div'); d.className = 'p-item' + (f.size > maxFile ? ' too-big' : '');
      var isImg = /^image\//.test(f.type);
      d.innerHTML = (isImg ? '<img alt="">' : '<div class="p-vid"><i class="fa-solid fa-film"></i></div>') +
        '<span class="p-name"></span><span class="p-size">' + fmt(f.size) + (f.size > maxFile ? ' – too large' : '') + '</span><button type="button" class="p-x" title="Remove">&times;</button>';
      if (isImg) $('img', d).src = URL.createObjectURL(f);
      $('.p-name', d).textContent = f.name;
      $('.p-x', d).addEventListener('click', function () { files.splice(i, 1); renderPending(); });
      list.appendChild(d);
    });
    pending.appendChild(list);
  };
  var addFiles = function (list) {
    Array.prototype.forEach.call(list, function (f) {
      if (!/^(image|video)\//.test(f.type) && !/\.(mov|m4v)$/i.test(f.name)) return;
      if (!files.some(function (x) { return x.name === f.name && x.size === f.size; })) files.push(f);
    });
    renderPending();
  };
  input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });
  ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('over'); }); });
  dz.addEventListener('drop', function (e) { addFiles(e.dataTransfer.files); });

  // Split files into batches that fit the server limits
  var batches = function (list) {
    var out = [], cur = [], size = 0, room = maxPost * 0.92;
    list.forEach(function (f) {
      if (cur.length && (size + f.size > room || cur.length >= maxCount)) { out.push(cur); cur = []; size = 0; }
      cur.push(f); size += f.size;
    });
    if (cur.length) out.push(cur);
    return out;
  };

  var overlay = $('#uploadOverlay'), bar = $('#upBar'), txt = $('#upText'), ttl = $('#upTitle');
  var send = function (fd, onProgress) {
    return new Promise(function (res, rej) {
      var x = new XMLHttpRequest();
      x.open('POST', form.getAttribute('action') || location.href);
      x.upload.onprogress = function (e) { if (e.lengthComputable) onProgress(e.loaded, e.total); };
      x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      x.onload = function () {
        if (x.status >= 400) return rej(new Error('Server error ' + x.status));
        try { res(JSON.parse(x.responseText).redirect); } catch (e) { res(x.responseURL); }
      };
      x.onerror = function () { rej(new Error('Network error – check your connection.')); };
      x.send(fd);
    });
  };

  form.addEventListener('submit', function (e) {
    var ok = files.filter(function (f) { return f.size <= maxFile; });
    if (files.length !== ok.length && !confirm((files.length - ok.length) + ' file(s) are larger than the server limit (' + fmt(maxFile) + ') and will be skipped. Continue?')) { e.preventDefault(); return; }
    if (!ok.length || !window.FormData) return; // normal submit
    e.preventDefault();
    var groups = batches(ok), total = ok.reduce(function (s, f) { return s + f.size; }, 0), done = 0;
    overlay.hidden = false;
    var progress = function (loaded) {
      var pct = Math.min(100, Math.round((done + loaded) / total * 100));
      bar.style.width = pct + '%'; txt.textContent = pct + '%  (' + fmt(done + loaded) + ' of ' + fmt(total) + ')';
    };
    var step = function (i, url) {
      if (i >= groups.length) { ttl.textContent = 'Done!'; location.href = url; return; }
      ttl.textContent = groups.length > 1 ? 'Uploading part ' + (i + 1) + ' of ' + groups.length + '…' : 'Uploading ' + ok.length + ' file(s)…';
      var fd;
      if (i === 0) { fd = new FormData(form); fd.delete('media[]'); }
      else { fd = new FormData(); fd.append('csrf', csrf()); fd.append('action', 'upload_more'); }
      groups[i].forEach(function (f) { fd.append('media[]', f, f.name); });
      var target = form.getAttribute('action');
      if (i > 0) { var m = /[?&]id=(\d+)/.exec(url || ''); if (!m) { location.href = url; return; } form.setAttribute('action', 'project.php?id=' + m[1]); }
      send(fd, progress).then(function (u) {
        groups[i].forEach(function (f) { done += f.size; });
        step(i + 1, u);
      }).catch(function (err) {
        overlay.hidden = true; form.setAttribute('action', target || '');
        alert('Upload failed: ' + err.message);
      });
    };
    step(0, null);
  });
})();
