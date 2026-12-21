/* Welcome, register (with SMS OTP), login, forgot password */
'use strict';

const logo = `<div class="logo">${ic('scan')}</div>`;
const pwField = (id, label, ph = '') => `<div class="f"><label>${label}</label><div class="ingrp"><input class="in" id="${id}" type="password" placeholder="${ph}" autocomplete="new-password">
  <button type="button" class="ib" onclick="const i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'">${ic('eye')}</button></div></div>`;

async function busy(btn, fn) {
  const t = btn.innerHTML;
  btn.disabled = true; btn.innerHTML = '<span class="spin" style="width:20px;height:20px;border-width:2px"></span>';
  try { return await fn(); } catch (e) { toast(e.message, 'err'); } finally { btn.disabled = false; btn.innerHTML = t; }
}

App.route('/welcome', (el) => {
  el.innerHTML = `<div class="auth">${logo}
    <h2>QuickPOS Cloud</h2><p class="lead">Fast mobile billing for your shop. Scan, bill, print — even offline.</p>
    <div class="feat">
      <div>${ic('scan')} Camera barcode scan</div><div>${ic('cloud')} Cloud + offline sync</div>
      <div>${ic('bt')} Bluetooth printing</div><div>${ic('layers')} Batch stock & GRN</div>
      <div>${ic('chart')} Profit reports</div><div>${ic('users')} Staff permissions</div>
    </div>
    <div class="sp"></div>
    <a class="btn block" href="#/register">Create free shop account</a>
    <a class="btn white block mt" href="#/login">I already have an account</a></div>`;
}, { auth: false, guestOnly: true });

App.route('/register', (el) => {
  el.innerHTML = `<div class="auth">${logo}<h2>Register your shop</h2><p class="lead">We will send a verification code to your mobile.</p>
    <form class="card" id="rf">
      <div class="f"><label>Shop name</label><input class="in" id="shop_name" required placeholder="e.g. Lanka Super Mart"></div>
      <div class="f"><label>Owner name</label><input class="in" id="owner_name" placeholder="Your name"></div>
      <div class="f"><label>Address</label><textarea class="in" id="address" rows="2" placeholder="No, Street, City"></textarea></div>
      <div class="f"><label>Mobile number</label><input class="in" id="mobile" type="tel" inputmode="tel" required placeholder="07X XXX XXXX"></div>
      ${pwField('password', 'Password', 'At least 6 characters')}
      ${pwField('password_confirm', 'Re-enter password')}
      <button class="btn block" id="rb">Register &amp; send OTP</button>
    </form>
    <p class="center">Already registered? <a href="#/login">Log in</a></p></div>`;
  $('#rf').onsubmit = (e) => {
    e.preventDefault();
    const d = Object.fromEntries(['shop_name', 'owner_name', 'address', 'mobile', 'password', 'password_confirm'].map((k) => [k, $('#' + k).value.trim()]));
    if (d.password !== d.password_confirm) return toast('Passwords do not match', 'err');
    busy($('#rb'), async () => {
      const r = await api('auth/register', d);
      Local.set('otp', { mobile: r.mobile, purpose: 'register', at: Date.now(), wait: r.resend_after, dev: r.dev_otp || '' });
      location.hash = '#/otp';
    });
  };
}, { auth: false, guestOnly: true });

App.route('/otp', (el) => {
  const o = Local.get('otp', null);
  if (!o) { location.hash = '#/login'; return; }
  const reset = o.purpose === 'reset';
  el.innerHTML = `<div class="auth">${logo}<h2>${reset ? 'Reset password' : 'Verify mobile'}</h2>
    <p class="lead">Enter the 6-digit code sent to <b>0${esc(o.mobile)}</b></p>
    <form class="card" id="of">
      <div class="otp">${'<input inputmode="numeric" autocomplete="one-time-code">'.repeat(6)}</div>
      ${o.dev ? `<p class="small muted center">Dev mode code: <b>${esc(o.dev)}</b></p>` : ''}
      ${reset ? pwField('password', 'New password', 'At least 6 characters') + pwField('password_confirm', 'Re-enter new password') : ''}
      <button class="btn block" id="ob">${reset ? 'Reset & log in' : 'Verify & continue'}</button>
      <p class="center small"><a href="javascript:void 0" id="resend"></a></p>
    </form><p class="center"><a href="#/${reset ? 'login' : 'register'}">Change number</a></p></div>`;
  const boxes = $$('.otp input');
  boxes.forEach((b, i) => {
    b.addEventListener('input', () => {
      const v = b.value.replace(/\D/g, '');
      if (v.length > 1) { // pasted or SMS auto-filled code
        v.split('').slice(0, 6 - i).forEach((c, j) => { if (boxes[i + j]) boxes[i + j].value = c; });
        boxes[Math.min(5, i + v.length - 1)].focus();
      } else {
        b.value = v; if (v && boxes[i + 1]) boxes[i + 1].focus();
      }
      if (!reset && boxes.every((x) => x.value)) $('#of').requestSubmit();
    });
    b.addEventListener('keydown', (e) => { if (e.key === 'Backspace' && !b.value && boxes[i - 1]) boxes[i - 1].focus(); });
  });
  boxes[0].focus();
  let timer;
  const tick = () => {
    const left = Math.ceil((o.at + (o.wait || 60) * 1000 - Date.now()) / 1000);
    const a = $('#resend'); if (!a) return clearInterval(timer);
    a.textContent = left > 0 ? `Resend code in ${left}s` : 'Resend code';
    a.style.pointerEvents = left > 0 ? 'none' : 'auto';
  };
  timer = setInterval(tick, 1000); tick();
  $('#resend').onclick = async () => {
    try {
      const r = await api('auth/resend-otp', { mobile: o.mobile, purpose: o.purpose });
      Object.assign(o, { at: Date.now(), wait: r.resend_after, dev: r.dev_otp || '' }); Local.set('otp', o);
      toast('New code sent', 'ok'); if (r.dev_otp) App.go();
    } catch (e) { toast(e.message, 'err'); }
  };
  $('#of').onsubmit = (e) => {
    e.preventDefault();
    const code = boxes.map((b) => b.value).join('');
    if (code.length !== 6) return toast('Enter the 6-digit code', 'err');
    busy($('#ob'), async () => {
      const r = reset
        ? await api('auth/reset', { mobile: o.mobile, code, password: $('#password').value, password_confirm: $('#password_confirm').value })
        : await api('auth/verify', { mobile: o.mobile, code });
      Local.del('otp');
      App.setSession(r);
      toast(reset ? 'Password changed' : 'Mobile verified. Welcome!', 'ok');
      location.hash = '#/home';
      Store.pull(true).catch(() => {});
    });
  };
  return () => clearInterval(timer);
}, { auth: false });

App.route('/login', (el) => {
  el.innerHTML = `<div class="auth">${logo}<h2>Welcome back</h2><p class="lead">Log in with your mobile number.</p>
    <form class="card" id="lf">
      <div class="f"><label>Mobile number</label><input class="in" id="mobile" type="tel" inputmode="tel" required placeholder="07X XXX XXXX" value="${esc(Local.get('last_mobile', ''))}"></div>
      ${pwField('password', 'Password')}
      <button class="btn block" id="lb">Log in</button>
      <p class="center small"><a href="#/forgot">Forgot password?</a></p>
    </form>
    <p class="center">New shop? <a href="#/register">Create account</a></p></div>`;
  $('#lf').onsubmit = (e) => {
    e.preventDefault();
    busy($('#lb'), async () => {
      const mobile = $('#mobile').value.trim();
      const r = await api('auth/login', { mobile, password: $('#password').value });
      Local.set('last_mobile', mobile);
      if (r.needs_verification) {
        Local.set('otp', { mobile: r.mobile, purpose: 'register', at: Date.now(), wait: r.resend_after, dev: r.dev_otp || '' });
        toast('Please verify your mobile number first');
        location.hash = '#/otp'; return;
      }
      if (App.user && App.user.shop_id !== r.user.shop_id) { await DB.clear('items'); await DB.clear('customers'); await DB.setKV('last_sync', null); }
      App.setSession(r);
      location.hash = '#/home';
      Store.pull(true).then(() => Store.flush()).catch(() => {});
    });
  };
}, { auth: false, guestOnly: true });

App.route('/forgot', (el) => {
  el.innerHTML = `<div class="auth">${logo}<h2>Forgot password</h2><p class="lead">We will SMS a reset code to your mobile.</p>
    <form class="card" id="ff"><div class="f"><label>Mobile number</label><input class="in" id="mobile" type="tel" inputmode="tel" required placeholder="07X XXX XXXX"></div>
    <button class="btn block" id="fb">Send code</button></form><p class="center"><a href="#/login">Back to login</a></p></div>`;
  $('#ff').onsubmit = (e) => {
    e.preventDefault();
    busy($('#fb'), async () => {
      const r = await api('auth/forgot', { mobile: $('#mobile').value });
      Local.set('otp', { mobile: r.mobile, purpose: 'reset', at: Date.now(), wait: r.resend_after, dev: r.dev_otp || '' });
      location.hash = '#/otp';
    });
  };
}, { auth: false, guestOnly: true });
