document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('adminHamburger');
  var sidebar = document.getElementById('adminSidebar');
  var overlay = document.getElementById('adminOverlay');

  function close() {
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('show');
  }
  if (btn && sidebar) {
    btn.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      var open = sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('show', open);
    });
    if (overlay) overlay.addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  }

  // Generic "enable/disable dependent fields" helper: <input data-controls="#selector">
  document.querySelectorAll('[data-controls]').forEach(function (master) {
    var targets = document.querySelectorAll(master.getAttribute('data-controls'));
    function sync() { targets.forEach(function (el) { el.classList.toggle('is-muted', !master.checked); }); }
    master.addEventListener('change', sync); sync();
  });

  /* ------------------------------------------------------------
     Select2 on every admin dropdown (add class "no-select2" to opt out).
     Select2 fires jQuery "change" events only, so we re-dispatch a
     native change event — that keeps every plain addEventListener('change')
     show/hide script on the admin pages working.
  ------------------------------------------------------------ */
  if (window.jQuery && jQuery.fn.select2) {
    var $ = window.jQuery;
    $('.admin-content select:not(.no-select2)').each(function () {
      var $s = $(this);
      $s.select2({
        width: '100%',
        minimumResultsForSearch: $s.find('option').length > 8 ? 0 : Infinity
      });
    });
    $(document).on('select2:select select2:clear', 'select', function () {
      this.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  // SMS page: show the fields for the chosen sending method
  var smsMethod = document.getElementById('smsMethod');
  if (smsMethod) {
    var syncSms = function () {
      document.querySelectorAll('.sms-api').forEach(function (el) { el.style.display = smsMethod.value === 'api' ? '' : 'none'; });
      document.querySelectorAll('.sms-url').forEach(function (el) { el.style.display = smsMethod.value === 'url' ? '' : 'none'; });
    };
    smsMethod.addEventListener('change', syncSms); syncSms();
  }

  // Show/hide SMTP-only fields depending on mailer type
  var mailer = document.getElementById('mailMailer');
  if (mailer) {
    var smtpOnly = document.querySelectorAll('.smtp-only');
    var syncMailer = function () { smtpOnly.forEach(function (el) { el.style.display = mailer.value === 'smtp' ? '' : 'none'; }); };
    mailer.addEventListener('change', syncMailer); syncMailer();
  }

  // SMTP presets
  document.querySelectorAll('[data-preset]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = JSON.parse(b.getAttribute('data-preset'));
      var host = document.querySelector('[name="mail_host"]');
      var port = document.querySelector('[name="mail_port"]');
      var enc = document.querySelector('[name="mail_encryption"]');
      if (host) host.value = p.host;
      if (port) port.value = p.port;
      if (enc) { enc.value = p.enc; if (window.jQuery) jQuery(enc).trigger('change.select2'); }
      if (mailer) { mailer.value = 'smtp'; if (window.jQuery) jQuery(mailer).trigger('change.select2'); mailer.dispatchEvent(new Event('change')); }
    });
  });
});
