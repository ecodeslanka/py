const mysql = require('mysql2/promise');
const config = require('./config');

let pool = null;

function getPool() {
  if (!pool) {
    pool = mysql.createPool({
      ...config.db,
      waitForConnections: true,
      connectionLimit: 8,
      dateStrings: true,
      charset: 'utf8mb4',
      timezone: '+05:30',
    });
    // Sri Lanka time for NOW(), CURDATE() etc.
    pool.pool.on('connection', (conn) => { conn.query("SET time_zone = '+05:30'"); });
  }
  return pool;
}

function resetPool() { if (pool) { pool.end().catch(() => {}); } pool = null; }

async function query(sql, params = []) {
  const [rows] = await getPool().query(sql, params);
  return rows;
}
async function one(sql, params = []) {
  const rows = await query(sql, params);
  return rows[0] || null;
}
async function insert(table, data) {
  const r = await query(`INSERT INTO \`${table}\` SET ?`, [data]);
  return r.insertId;
}
async function update(table, data, where, whereParams) {
  return query(`UPDATE \`${table}\` SET ? WHERE ${where}`, [data, ...whereParams]);
}

module.exports = { getPool, resetPool, query, one, insert, update };
