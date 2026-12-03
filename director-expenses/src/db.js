const mysql = require('mysql2/promise');

let pool = null;
let ready = false;
let lastError = null;

function getPool() {
  if (!pool) {
    pool = mysql.createPool({
      host: process.env.DB_HOST || 'localhost',
      port: Number(process.env.DB_PORT || 3306),
      user: process.env.DB_USER,
      password: process.env.DB_PASSWORD,
      database: process.env.DB_NAME,
      waitForConnections: true,
      connectionLimit: Number(process.env.DB_POOL || 5),
      dateStrings: true,
      decimalNumbers: true,
      charset: 'utf8mb4',
      enableKeepAlive: true,
    });
  }
  return pool;
}

async function query(sql, params = []) {
  const [rows] = await getPool().query(sql, params);
  return rows;
}

const SCHEMA = [
  `CREATE TABLE IF NOT EXISTS companies (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(150) NOT NULL,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS categories (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(100) NOT NULL,
     icon VARCHAR(16) DEFAULT '📁',
     color VARCHAR(16) DEFAULT '#2563eb',
     is_default TINYINT(1) NOT NULL DEFAULT 0,
     sort_order INT NOT NULL DEFAULT 0,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS expenses (
     id INT AUTO_INCREMENT PRIMARY KEY,
     company_id INT NOT NULL,
     category_id INT NULL,
     expense_date DATE NOT NULL,
     amount DECIMAL(14,2) NOT NULL DEFAULT 0,
     description TEXT,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
     INDEX idx_company_date (company_id, expense_date),
     CONSTRAINT fk_exp_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
     CONSTRAINT fk_exp_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS attachments (
     id INT AUTO_INCREMENT PRIMARY KEY,
     expense_id INT NOT NULL,
     storage_key VARCHAR(500) NOT NULL,
     file_name VARCHAR(255) NOT NULL,
     mime_type VARCHAR(100) NOT NULL,
     size_bytes INT NOT NULL DEFAULT 0,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     INDEX idx_att_expense (expense_id),
     CONSTRAINT fk_att_expense FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE CASCADE
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS app_settings (
     skey VARCHAR(64) PRIMARY KEY,
     svalue TEXT
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
];

const DEFAULT_CATEGORIES = [
  ['General', '📦', '#2563eb', 1],
  ['Fuel', '⛽', '#f97316', 0],
  ['Food & Meals', '🍽️', '#ef4444', 0],
  ['Travel', '✈️', '#0ea5e9', 0],
  ['Office Supplies', '📎', '#8b5cf6', 0],
  ['Utilities', '💡', '#eab308', 0],
  ['Rent', '🏢', '#14b8a6', 0],
  ['Salaries', '👥', '#22c55e', 0],
  ['Maintenance', '🔧', '#64748b', 0],
  ['Phone & Internet', '📱', '#06b6d4', 0],
  ['Entertainment', '🎉', '#ec4899', 0],
];

async function migrate() {
  for (const sql of SCHEMA) await query(sql);
  const [{ n }] = await query('SELECT COUNT(*) AS n FROM categories');
  if (n === 0) {
    let i = 0;
    for (const [name, icon, color, def] of DEFAULT_CATEGORIES) {
      await query('INSERT INTO categories (name, icon, color, is_default, sort_order) VALUES (?,?,?,?,?)',
        [name, icon, color, def, i++]);
    }
  }
  ready = true;
  lastError = null;
}

async function init() {
  try {
    await migrate();
    console.log('[db] connected & migrated');
  } catch (e) {
    lastError = e;
    console.error('[db] init failed:', e.message, '- retrying in 15s');
    setTimeout(init, 15000);
  }
}

module.exports = {
  query,
  getPool,
  init,
  isReady: () => ready,
  lastError: () => lastError,
};
