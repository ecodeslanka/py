/* Local item/customer cache + offline outbox + sync engine */
'use strict';

const Store = {
  items: new Map(),      // id -> item (with batches)
  byCode: new Map(),     // code(lowercase) -> id
  customers: new Map(),  // key -> customer
  syncing: false,
  lastSync: null,

  async load() {
    const [items, customers] = await Promise.all([DB.all('items'), DB.all('customers')]);
    this.items.clear(); this.byCode.clear(); this.customers.clear();
    items.forEach((it) => this._index(it));
    customers.forEach((c) => this.customers.set(c.key, c));
    this.lastSync = await DB.getKV('last_sync');
  },

  _index(it) {
    const old = this.items.get(it.id);
    if (old) this.byCode.delete(String(old.code).toLowerCase());
    if (+it.active === 0) { this.items.delete(it.id); return; }
    this.items.set(it.id, it);
    this.byCode.set(String(it.code).toLowerCase(), it.id);
  },

  /** Save/refresh one item locally (after create/edit/GRN). */
  async putItem(it) {
    if (!it) return;
    it.id = +it.id;
    if (it.batches) it.batches = it.batches.filter((b) => num(b.qty) !== 0);
    this._index(it);
    if (+it.active === 0) await DB.del('items', it.id); else await DB.put('items', it);
  },

  findByCode(code) {
    const id = this.byCode.get(String(code).trim().toLowerCase());
    return id ? this.items.get(id) : null;
  },

  search(text, limit = 30) {
    const s = String(text).trim().toLowerCase();
    if (!s) return [];
    const out = [];
    for (const it of this.items.values()) {
      const hay = (it.code + ' ' + it.name + ' ' + (it.name_si || '') + ' ' + (it.category || '')).toLowerCase();
      if (hay.includes(s)) { out.push(it); }
    }
    out.sort((a, b) => (String(a.code).toLowerCase() === s ? -1 : 0) - (String(b.code).toLowerCase() === s ? -1 : 0)
      || (a.name.toLowerCase().startsWith(s) ? -1 : 0) - (b.name.toLowerCase().startsWith(s) ? -1 : 0) || a.name.localeCompare(b.name));
    return out.slice(0, limit);
  },

  /** Price options for billing: batches with stock that have different selling prices. */
  priceOptions(it) {
    const seen = new Map();
    for (const b of (it.batches || [])) {
      if (num(b.qty) <= 0) continue;
      const key = r2(b.our_price) + '|' + r2(b.sell_price);
      if (!seen.has(key)) seen.set(key, { ...b, qty: num(b.qty) }); else seen.get(key).qty += num(b.qty);
    }
    const arr = [...seen.values()];
    if (!arr.length) arr.push({ id: null, batch_no: '', our_price: it.our_price, sell_price: it.sell_price, qty: num(it.stock_qty) });
    return arr;
  },

  async pull(full = false) {
    const since = full ? '' : (await DB.getKV('last_sync')) || '';
    const r = await api('sync/pull', { since }, { timeout: 60000 });
    if (r.full) await DB.clear('items');
    for (const it of r.items) { it.id = +it.id; }
    await DB.putMany('items', r.items.filter((i) => +i.active !== 0));
    for (const it of r.items) if (+it.active === 0) await DB.del('items', it.id);
    // customers: keep un-synced local ones
    const local = [...this.customers.values()].filter((c) => c.pending);
    const cust = r.customers.map((c) => ({ ...c, key: 'c' + c.id }));
    await DB.putMany('customers', cust.concat(local), true);
    if (r.shop) { App.shop = r.shop; Local.set('shop', r.shop); }
    await DB.setKV('last_sync', r.server_time);
    await this.load();
    return r;
  },

  /** Reduce local stock after a bill so offline billing stays accurate. */
  async applySale(lines) {
    for (const l of lines) {
      const it = this.items.get(l.item_id);
      if (!it) continue;
      it.stock_qty = num(it.stock_qty) - num(l.qty);
      let left = num(l.qty);
      const bs = (it.batches || []).slice().sort((a, b) => (b.id == l.batch_id) - (a.id == l.batch_id));
      for (const b of bs) { if (left <= 0) break; const take = Math.min(Math.max(num(b.qty), 0), left); b.qty = num(b.qty) - take; left -= take; }
      if (left > 0 && bs[0]) bs[0].qty = num(bs[0].qty) - left;
      await DB.put('items', it);
    }
  },

  async addCustomer(c) {
    c.key = c.id ? 'c' + c.id : 'u' + c.uuid;
    this.customers.set(c.key, c);
    await DB.put('customers', c);
    return c;
  },

  /* ---- outbox ---- */
  async queue(sale) { await DB.put('outbox', sale); App.updateBadge(); },
  async pending() { return (await DB.all('outbox')).sort((a, b) => (a.sold_at > b.sold_at ? 1 : -1)); },

  async flush() {
    if (this.syncing || !navigator.onLine || !App.token) return;
    this.syncing = true;
    try {
      const sales = await this.pending();
      const custs = [...this.customers.values()].filter((c) => c.pending);
      if (sales.length || custs.length) {
        const r = await api('sync/push', { sales, customers: custs.map((c) => ({ uuid: c.uuid, name: c.name, mobile: c.mobile, address: c.address })) }, { timeout: 60000 });
        for (const c of r.customers) if (c.ok) { await DB.del('customers', 'u' + c.uuid); this.customers.delete('u' + c.uuid); }
        let okN = 0, bad = [];
        for (const s of r.sales) {
          if (s.ok) {
            okN++;
            await DB.del('outbox', s.uuid);
            const b = await DB.get('bills', s.uuid);
            if (b) { b.invoice_no = s.invoice_no; b.synced = true; await DB.put('bills', b); }
          } else {
            bad.push(s.error);
            const ob = await DB.get('outbox', s.uuid);
            if (ob) { ob.last_error = s.error; await DB.put('outbox', ob); }
          }
        }
        if (okN) toast(`${okN} offline bill(s) synced`, 'ok');
        if (bad.length) toast('Sync problem: ' + bad[0], 'err');
      }
      await this.pull(false);
    } catch (e) {
      if (!(e instanceof NetError)) console.warn(e);
    } finally {
      this.syncing = false;
      App.updateBadge();
    }
  },
};
