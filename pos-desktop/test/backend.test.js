'use strict';
const assert = require('assert');
const fs = require('fs'), os = require('os'), path = require('path');
const { createBackend } = require('../backend');

const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'pos-test-'));
const be = createBackend({ dataDir: path.join(dir, 'data'), defaultBackupDir: path.join(dir, 'bk') });
const C = (n, ...a) => be.call(n, a);

assert.throws(() => C('items.list', {}), /sign in/);
assert.throws(() => C('login', 'admin', 'bad'), /Wrong/);
C('login', 'admin', 'admin');
const rice = C('items.save', { name: 'Rice', cost: 100, price: 150, stock: 10, minStock: 2 });
const cust = C('customers.save', { name: 'Ann', creditLimit: 300 });

// cash sale
let s = C('sales.create', { lines: [{ itemId: rice.id, qty: 2, price: 150 }], tendered: 500 });
assert.strictEqual(s.total, 300); assert.strictEqual(s.change, 200); assert.strictEqual(s.profit, 100);
// credit sale needs customer, respects limit
assert.throws(() => C('sales.create', { lines: [{ itemId: rice.id, qty: 1, price: 150 }], tendered: 0 }), /customer/);
s = C('sales.create', { customerId: cust.id, lines: [{ itemId: rice.id, qty: 2, price: 150 }], tendered: 0 });
assert.strictEqual(s.due, 300);
assert.throws(() => C('sales.create', { customerId: cust.id, lines: [{ itemId: rice.id, qty: 1, price: 150 }], tendered: 0 }), /limit/);
assert.strictEqual(C('customers.list')[0].balance, 300);
C('customers.pay', { customerId: cust.id, amount: 100 });
assert.strictEqual(C('customers.list')[0].balance, 200);
// void restores stock and balance
assert.strictEqual(C('items.list', {})[0].stock, 6);
C('sales.void', s.id);
assert.strictEqual(C('items.list', {})[0].stock, 8);
assert.strictEqual(C('customers.list')[0].balance, -100);
// profit report with discount + expense
C('settings.save', { taxRate: 10 });
s = C('sales.create', { lines: [{ itemId: rice.id, qty: 1, price: 150 }], discount: 50 });
assert.strictEqual(s.tax, 10); assert.strictEqual(s.total, 110);
C('expenses.save', { title: 'Rent', amount: 20 });
const r = C('reports.profit', {}).summary;
assert.strictEqual(r.grossProfit, 100 + 0); // 100 (first sale) + 0 (second: 100-100)
assert.strictEqual(r.netProfit, 80);
// cashier can't see cost or admin pages
C('users.save', { name: 'Bob', username: 'bob', password: 'pw12', role: 'cashier' });
C('login', 'bob', 'pw12');
assert.strictEqual(C('items.list', {})[0].cost, undefined);
assert.throws(() => C('reports.profit', {}), /Administrator/);
C('login', 'admin', 'admin');
// backup + restore
const b = C('backup.now');
assert.ok(fs.existsSync(path.join(dir, 'bk', b.name)));
C('items.save', { name: 'Tea', price: 5 });
C('backup.restore', b.name);
C('login', 'admin', 'admin');
assert.strictEqual(C('items.list', {}).length, 1);

// ---- GRN / suppliers / stock log / bill edit / cash book ----
const today = new Date(); const pad = (n) => String(n).padStart(2, '0');
const ymd = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;
C('settings.save', { taxRate: 0 });
const sup = C('suppliers.save', { name: 'ABC Traders', opening: 50 });
const tea = C('items.save', { name: 'Tea', cost: 10, price: 15, stock: 0 });
const g = C('grn.create', { supplierId: sup.id, invoiceNo: 'S-77', lines: [{ itemId: tea.id, qty: 100, cost: 12, price: 18 }], discount: 100, paid: 400, method: 'Cash' });
assert.strictEqual(g.total, 1100); assert.strictEqual(g.due, 700);
let t = C('items.list', {}).find((i) => i.id === tea.id);
assert.strictEqual(t.stock, 100); assert.strictEqual(t.cost, 12); assert.strictEqual(t.price, 18);
assert.strictEqual(C('suppliers.list')[0].balance, 750);           // 50 opening + 700 due
C('suppliers.pay', { supplierId: sup.id, amount: 250, method: 'Bank' });
assert.strictEqual(C('suppliers.list')[0].balance, 500);
C('stock.adjust', { itemId: tea.id, mode: 'set', qty: 95, reason: 'Stock take' });
assert.strictEqual(C('items.list', {}).find((i) => i.id === tea.id).stock, 95);
const log = C('stock.log', { itemId: tea.id });
assert.deepStrictEqual(log.map((e) => e.type), ['adjust', 'grn', 'opening'].filter((x) => x !== 'opening'));
assert.strictEqual(log[0].qty, -5);
// edit a bill: change qty, stock + log follow, credit recalculated
let bill = C('sales.create', { lines: [{ itemId: tea.id, qty: 5, price: 18 }], tendered: 90 });
assert.strictEqual(C('items.list', {}).find((i) => i.id === tea.id).stock, 90);
bill = C('sales.update', bill.id, { lines: [{ itemId: tea.id, qty: 8, price: 18 }], tendered: 144 });
assert.strictEqual(bill.total, 144); assert.strictEqual(C('items.list', {}).find((i) => i.id === tea.id).stock, 87);
assert.strictEqual(C('sales.get', bill.id).history.length, 1);
// cash book: opening 0 + cash sale 144 + earlier cash sales - GRN cash 400
C('cashbook.entry', { type: 'out', title: 'Tea for staff', amount: 20 });
const day = C('cashbook.day', ymd);
const expectIn = day.rows.reduce((a, r) => a + r.in, 0), expectOut = day.rows.reduce((a, r) => a + r.out, 0);
assert.strictEqual(day.closing, Math.round((day.opening + expectIn - expectOut) * 100) / 100);
assert.ok(day.rows.some((r) => r.type === 'grn' && r.out === 400));
assert.ok(!day.rows.some((r) => r.method === 'Bank'));                // bank payment is not cash
assert.ok(day.other.some((o) => o.method === 'Bank' && o.out === 250));
const cl = C('cashbook.close', ymd, day.closing - 10, 'short');
assert.strictEqual(cl.diff, -10);
assert.strictEqual(C('cashbook.days', {})[0].counted, day.closing - 10);
C('grn.void', g.id);
assert.strictEqual(C('items.list', {}).find((i) => i.id === tea.id).stock, 87 - 100);
// cashier cannot edit bills unless allowed
C('login', 'bob', 'pw12');
assert.throws(() => C('sales.update', bill.id, { lines: [{ itemId: tea.id, qty: 1, price: 18 }] }), /not allowed|Administrator/);
assert.throws(() => C('grn.list', {}), /Administrator/);
C('login', 'admin', 'admin');

// ---- categories + expense categories ----
const ec = C('categories.list', 'expense');
assert.ok(ec.some((c) => c.name === 'Rent') && ec.length >= 8);                    // seeded defaults
const ic = C('categories.save', { type: 'item', name: 'Beverages' });
assert.throws(() => C('categories.save', { type: 'item', name: 'beverages' }), /already exists/);
const soda = C('items.save', { name: 'Soda', cost: 20, price: 35, stock: 10, category: 'Beverages' });
assert.strictEqual(soda.category, 'Beverages');
C('items.save', { name: 'Biscuit', cost: 10, price: 18, stock: 5, category: 'Snacks (auto)' }); // unknown -> auto-created
assert.ok(C('categories.list', 'item').some((c) => c.name === 'Snacks (auto)'));
C('categories.save', { id: ic.id, type: 'item', name: 'Drinks' });                   // rename cascades
assert.strictEqual(C('items.list', {}).find((i) => i.id === soda.id).category, 'Drinks');
const sale2 = C('sales.create', { lines: [{ itemId: soda.id, qty: 2, price: 35 }], tendered: 70 });
const rep = C('reports.profit', {});
assert.ok(rep.byCategory.some((c) => c.category === 'Drinks' && c.qty === 2 && c.profit === 30));
C('expenses.save', { title: 'July rent', amount: 100, category: 'Rent' });
C('expenses.save', { title: 'Bulbs', amount: 40, category: 'Electricity' });
C('expenses.save', { title: 'Misc', amount: 5 });
const r2 = C('reports.profit', {});
assert.strictEqual(r2.expensesByCategory.find((c) => c.category === 'Rent').amount, 100);
assert.ok(r2.expensesByCategory.some((c) => c.category === 'Uncategorised'));
assert.strictEqual(C('expenses.list', { category: 'Rent' }).length, 1);
assert.strictEqual(C('expenses.list', { category: '__none__' }).filter((e) => e.title === 'Misc').length, 1);
const rentCat = ec.find((c) => c.name === 'Rent');
C('categories.delete', rentCat.id);
assert.strictEqual(C('expenses.list', { category: '__none__' }).filter((e) => e.title === 'July rent').length, 1); // uncategorised, not lost
const newCat = C('categories.save', { type: 'expense', name: 'Packaging' });
assert.ok(newCat.id > 8 && C('categories.list').filter((c) => c.id === newCat.id).length === 1);  // no id collision
C('login', 'bob', 'pw12');
assert.throws(() => C('categories.save', { type: 'item', name: 'X' }), /Administrator/);
C('login', 'admin', 'admin');

// ---- full invoice delete / restore ----
const dsup = C('customers.save', { name: 'Del Cust', creditLimit: 0 });
const dit = C('items.save', { name: 'Delitem', cost: 10, price: 25, stock: 20 });
const dsale = C('sales.create', { customerId: dsup.id, lines: [{ itemId: dit.id, qty: 4, price: 25 }], tendered: 40 });   // due 60
assert.strictEqual(C('items.list', {}).find((i) => i.id === dit.id).stock, 16);
assert.strictEqual(C('customers.list').find((c) => c.id === dsup.id).balance, 60);
const dres = C('sales.delete', [dsale.id], 'wrong customer');
assert.deepStrictEqual(dres.numbers, [dsale.no]);
assert.strictEqual(C('items.list', {}).find((i) => i.id === dit.id).stock, 20);                // stock returned
assert.strictEqual(C('customers.list').find((c) => c.id === dsup.id).balance, 0);              // credit removed
assert.ok(!C('sales.list', {}).some((s) => s.id === dsale.id));
const dlog = C('sales.deleted', {});
assert.ok(dlog.length >= 1 && dlog[0].deleteReason === 'wrong customer' && dlog[0].deletedBy);
assert.ok(C('stock.log', { itemId: dit.id }).some((e) => e.type === 'invoice-delete' && e.qty === 4));
C('sales.restore', dsale.id);                                                                   // restore puts everything back
assert.strictEqual(C('items.list', {}).find((i) => i.id === dit.id).stock, 16);
assert.strictEqual(C('customers.list').find((c) => c.id === dsup.id).balance, 60);
assert.ok(!C('sales.deleted', {}).some((s) => s.id === dsale.id));
// deleting a VOIDED invoice must not return stock twice; multi-delete works
const v1 = C('sales.create', { lines: [{ itemId: dit.id, qty: 2, price: 25 }] }); C('sales.void', v1.id);
const v2 = C('sales.create', { lines: [{ itemId: dit.id, qty: 1, price: 25 }] });
const stockBefore = C('items.list', {}).find((i) => i.id === dit.id).stock;                      // 16 -2 +2 -1 = 15
C('sales.delete', [v1.id, v2.id], 'cleanup');
assert.strictEqual(C('items.list', {}).find((i) => i.id === dit.id).stock, stockBefore + 1);     // only v2 returned
C('login', 'bob', 'pw12');
assert.throws(() => C('sales.delete', [dsale.id], 'x'), /Administrator/);
C('login', 'admin', 'admin');
// layout defaults + custom margins persist
assert.strictEqual(C('settings.get').layout['80mm'].top, 2);
C('settings.save', { layout: { '80mm': { top: -3, bottom: 8 } } });
assert.strictEqual(C('settings.get').layout['80mm'].top, -3);
assert.strictEqual(C('settings.get').layout['80mm'].left, 4);                                    // untouched values kept
be.flush();
console.log('all backend tests passed');
