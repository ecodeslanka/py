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

// All tables start with pm_ so this app can share a database with another app.
const SCHEMA = [
  `CREATE TABLE IF NOT EXISTS pm_users (
     id INT AUTO_INCREMENT PRIMARY KEY,
     name VARCHAR(100) NOT NULL,
     mobile VARCHAR(20) NOT NULL UNIQUE,
     password_hash VARCHAR(200) NOT NULL,
     pw_version INT NOT NULL DEFAULT 1,
     currency VARCHAR(10) NOT NULL DEFAULT 'LKR',
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS pm_categories (
     id INT AUTO_INCREMENT PRIMARY KEY,
     user_id INT NOT NULL,
     type ENUM('expense','income') NOT NULL,
     name VARCHAR(60) NOT NULL,
     icon VARCHAR(30) NOT NULL DEFAULT 'wallet',
     color VARCHAR(16) NOT NULL DEFAULT '#f4736b',
     sort_order INT NOT NULL DEFAULT 0,
     INDEX idx_cat_user (user_id, type),
     CONSTRAINT fk_pmcat_user FOREIGN KEY (user_id) REFERENCES pm_users(id) ON DELETE CASCADE
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS pm_transactions (
     id INT AUTO_INCREMENT PRIMARY KEY,
     user_id INT NOT NULL,
     type ENUM('expense','income') NOT NULL,
     category_id INT NULL,
     amount DECIMAL(14,2) NOT NULL,
     tx_date DATE NOT NULL,
     note VARCHAR(500) NOT NULL DEFAULT '',
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     INDEX idx_tx_user_date (user_id, tx_date),
     CONSTRAINT fk_pmtx_user FOREIGN KEY (user_id) REFERENCES pm_users(id) ON DELETE CASCADE,
     CONSTRAINT fk_pmtx_cat FOREIGN KEY (category_id) REFERENCES pm_categories(id) ON DELETE SET NULL
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS pm_attachments (
     id INT AUTO_INCREMENT PRIMARY KEY,
     user_id INT NOT NULL,
     transaction_id INT NOT NULL,
     storage_key VARCHAR(400) NOT NULL,
     file_name VARCHAR(200) NOT NULL,
     mime_type VARCHAR(100) NOT NULL,
     size_bytes INT NOT NULL DEFAULT 0,
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     INDEX idx_att_tx (transaction_id),
     CONSTRAINT fk_pmatt_tx FOREIGN KEY (transaction_id) REFERENCES pm_transactions(id) ON DELETE CASCADE,
     CONSTRAINT fk_pmatt_user FOREIGN KEY (user_id) REFERENCES pm_users(id) ON DELETE CASCADE
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
  `CREATE TABLE IF NOT EXISTS pm_settings (
     skey VARCHAR(64) PRIMARY KEY,
     svalue TEXT
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`,
];

async function init() {
  try {
    for (const sql of SCHEMA) await query(sql);
    ready = true; lastError = null;
    console.log('[db] connected & migrated');
  } catch (e) {
    lastError = e;
    console.error('[db] init failed:', e.message, '- retrying in 15s');
    setTimeout(init, 15000);
  }
}

module.exports = { query, init, isReady: () => ready, lastError: () => lastError };
