'use strict';
const { DatabaseSync } = require('node:sqlite');
const path = require('node:path');
const fs = require('node:fs');

function openDatabase(file) {
  const target = file || process.env.DB_PATH || path.join(__dirname, '..', '..', 'data.db');
  if (target !== ':memory:') fs.mkdirSync(path.dirname(target), { recursive: true });
  const db = new DatabaseSync(target);
  db.exec(`
    PRAGMA journal_mode = WAL;
    CREATE TABLE IF NOT EXISTS users (
      id INTEGER PRIMARY KEY, name TEXT NOT NULL, role TEXT NOT NULL,
      pin_hash TEXT NOT NULL, pin_salt TEXT NOT NULL, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS sessions (
      token TEXT PRIMARY KEY, user_id INTEGER NOT NULL, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS orders (
      id INTEGER PRIMARY KEY, code TEXT UNIQUE NOT NULL, client TEXT NOT NULL,
      site TEXT NOT NULL DEFAULT '', family TEXT NOT NULL DEFAULT '',
      target_date TEXT NOT NULL DEFAULT '', spec TEXT NOT NULL DEFAULT '{}',
      status TEXT NOT NULL, created_by INTEGER, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS quotes (
      id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL, version INTEGER NOT NULL,
      status TEXT NOT NULL, commercial TEXT NOT NULL DEFAULT '{}',
      created_by INTEGER, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS work_orders (
      id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL, division TEXT NOT NULL,
      status TEXT NOT NULL DEFAULT 'Belum Dimulai', progress INTEGER NOT NULL DEFAULT 0,
      note TEXT NOT NULL DEFAULT '', component TEXT NOT NULL DEFAULT '',
      component_eta TEXT NOT NULL DEFAULT '', updated_at TEXT NOT NULL,
      UNIQUE(order_id, division));
    CREATE TABLE IF NOT EXISTS qc_records (
      id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL, result TEXT NOT NULL,
      target_division TEXT NOT NULL DEFAULT '', note TEXT NOT NULL DEFAULT '',
      created_by INTEGER, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS shipments (
      id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL, schedule TEXT NOT NULL DEFAULT '',
      document_note TEXT NOT NULL DEFAULT '', handover TEXT NOT NULL DEFAULT '',
      warranty_until TEXT NOT NULL DEFAULT '', status TEXT NOT NULL,
      created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS rush_requests (
      id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL, reason TEXT NOT NULL,
      requested_date TEXT NOT NULL DEFAULT '', estimate TEXT NOT NULL DEFAULT '{}',
      sales_lead_approval TEXT NOT NULL DEFAULT '', tech_lead_approval TEXT NOT NULL DEFAULT '',
      created_by INTEGER, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS notifications (
      id INTEGER PRIMARY KEY, role TEXT NOT NULL, message TEXT NOT NULL,
      is_read INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS audit_logs (
      id INTEGER PRIMARY KEY, actor TEXT NOT NULL, action TEXT NOT NULL,
      detail TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL);
  `);
  return db;
}

module.exports = { openDatabase };
