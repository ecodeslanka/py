// PayHere (Sri Lanka) checkout + notify verification
const crypto = require('crypto');
const settings = require('./settings');

const md5U = (s) => crypto.createHash('md5').update(s).digest('hex').toUpperCase();

async function checkout({ orderId, amount, items, student, baseUrl }) {
  const s = await settings.all();
  const amt = Number(amount).toFixed(2);
  const hash = md5U(s.payhere_merchant_id + orderId + amt + 'LKR' + md5U(s.payhere_secret));
  const parts = String(student.name || 'Student').trim().split(/\s+/);
  return {
    action: s.payhere_sandbox === '1' ? 'https://sandbox.payhere.lk/pay/checkout' : 'https://www.payhere.lk/pay/checkout',
    fields: {
      merchant_id: s.payhere_merchant_id,
      return_url: `${baseUrl}/portal/payments?paid=1`,
      cancel_url: `${baseUrl}/portal/payments?cancel=1`,
      notify_url: `${baseUrl}/payhere/notify`,
      order_id: orderId, items, currency: 'LKR', amount: amt,
      first_name: parts[0], last_name: parts.slice(1).join(' ') || '-',
      email: student.email || s.email || 'student@example.com', phone: '0' + student.mobile,
      address: 'Sri Lanka', city: 'Sri Lanka', country: 'Sri Lanka', hash,
    },
  };
}

async function verify(body) {
  const s = await settings.all();
  const local = md5U(s.payhere_merchant_id + body.order_id + body.payhere_amount + body.payhere_currency + body.status_code + md5U(s.payhere_secret));
  return local === String(body.md5sig || '').toUpperCase() && String(body.merchant_id) === String(s.payhere_merchant_id);
}

module.exports = { checkout, verify };
