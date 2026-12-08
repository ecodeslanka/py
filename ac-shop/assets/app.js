(function () {
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  // side drawer
  $$('[data-open-side]').forEach(b => b.addEventListener('click', () => document.body.classList.add('side-open')));
  $$('[data-close-side]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('side-open')));
  // dismiss flash
  $$('[data-dismiss]').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));
  setTimeout(() => $$('.flash.success').forEach(f => f.remove()), 6000);
  // confirm forms / links
  document.addEventListener('submit', e => {
    const f = e.target.closest('[data-confirm]');
    if (f && !confirm(f.dataset.confirm)) e.preventDefault();
  });
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-confirm]');
    if (a && !confirm(a.dataset.confirm)) e.preventDefault();
  });
  // simple rich text editor (bold / italic / underline) -> hidden input
  $$('[data-rte]').forEach(wrap => {
    const ed = wrap.querySelector('.rte'), hidden = wrap.querySelector('input[type=hidden]');
    wrap.querySelectorAll('[data-cmd]').forEach(b => b.addEventListener('click', ev => {
      ev.preventDefault(); ed.focus(); document.execCommand(b.dataset.cmd, false, null);
    }));
    const sync = () => hidden.value = ed.innerHTML;
    ed.addEventListener('input', sync);
    wrap.closest('form').addEventListener('submit', sync);
  });
  // toggle elements by select value: data-show-when="selectId:value1,value2"
  $$('[data-show-when]').forEach(el => {
    const [id, vals] = el.dataset.showWhen.split(':');
    const sel = document.getElementById(id);
    const upd = () => el.style.display = vals.split(',').includes(sel.value) ? '' : 'none';
    sel.addEventListener('change', upd); upd();
  });
  // auto-submit filters
  $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
})();
