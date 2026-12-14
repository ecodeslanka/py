const ah = (fn) => (req, res, next) => Promise.resolve(fn(req, res, next)).catch(next);
class HttpError extends Error { constructor(status, message) { super(message); this.status = status; } }
const isDate = (s) => typeof s === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(s);
function toId(v) {
  const n = Number(v);
  if (!Number.isInteger(n) || n <= 0) throw new HttpError(400, 'Invalid id');
  return n;
}
/** Keep digits (and a leading +). 077 123 4567 -> 0771234567 */
function cleanMobile(v) {
  const s = String(v || '').trim();
  const plus = s.startsWith('+') ? '+' : '';
  const digits = s.replace(/\D/g, '');
  if (digits.length < 9 || digits.length > 15) throw new HttpError(400, 'Enter a valid mobile number');
  return plus + digits;
}
module.exports = { ah, HttpError, isDate, toId, cleanMobile };
