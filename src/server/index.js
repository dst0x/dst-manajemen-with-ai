'use strict';
const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const { openDatabase } = require('./db');
const { ROLES, makePinRecord, pinMatches, makeToken } = require('./auth');
const svc = require('./services');
const catalog = require('../data/catalog');

const CLIENT_DIR = path.join(__dirname, '..', 'client');
const MIME = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css' };

function sendJson(res, status, value) {
  res.writeHead(status, { 'content-type': 'application/json' });
  res.end(JSON.stringify(value));
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    let raw = '';
    req.on('data', (chunk) => { raw += chunk; if (raw.length > 1e6) reject(new Error('Body terlalu besar.')); });
    req.on('end', () => {
      if (!raw) return resolve({});
      try { resolve(JSON.parse(raw)); } catch { reject(new svc.ServiceError(400, 'JSON tidak valid.')); }
    });
    req.on('error', reject);
  });
}

function currentUser(db, req) {
  const token = (req.headers.authorization || '').replace(/^Bearer /, '');
  if (!token) return null;
  return db.prepare(`SELECT users.* FROM sessions
    JOIN users ON users.id = sessions.user_id WHERE sessions.token = ?`).get(token) || null;
}

function requireUser(db, req) {
  const user = currentUser(db, req);
  if (!user) throw new svc.ServiceError(401, 'Silakan masuk dulu.');
  return user;
}

function requireRole(user, roles) {
  if (!roles.includes(user.role)) throw new svc.ServiceError(403, 'Peran ini tidak boleh melakukan aksi tersebut.');
}

function publicUser(user) {
  return { id: user.id, name: user.name, role: user.role };
}

async function handleApi(db, req, res, url) {
  const parts = url.pathname.split('/').filter(Boolean); // ['api', ...]
  const body = req.method === 'GET' ? {} : await readBody(req);
  const route = parts.slice(1).join('/');

  if (route === 'bootstrap' && req.method === 'GET') {
    const n = db.prepare('SELECT COUNT(*) AS n FROM users').get().n;
    return sendJson(res, 200, { needsSetup: n === 0 });
  }
  if (route === 'setup' && req.method === 'POST') {
    const n = db.prepare('SELECT COUNT(*) AS n FROM users').get().n;
    if (n > 0) throw new svc.ServiceError(400, 'Akun Manajemen sudah dibuat.');
    if (!body.name || !body.pin || String(body.pin).length < 4) {
      throw new svc.ServiceError(400, 'Nama dan PIN minimal 4 digit wajib diisi.');
    }
    const pin = makePinRecord(body.pin);
    const info = db.prepare(`INSERT INTO users (name, role, pin_hash, pin_salt, created_at)
      VALUES (?, 'manajemen', ?, ?, ?)`).run(body.name, pin.hash, pin.salt, new Date().toISOString());
    const user = db.prepare('SELECT * FROM users WHERE id = ?').get(info.lastInsertRowid);
    const token = makeToken();
    db.prepare('INSERT INTO sessions (token, user_id, created_at) VALUES (?, ?, ?)')
      .run(token, user.id, new Date().toISOString());
    return sendJson(res, 201, { token, user: publicUser(user) });
  }
  if (route === 'login' && req.method === 'POST') {
    const user = db.prepare('SELECT * FROM users WHERE name = ?').get(body.name || '');
    if (!user || !pinMatches(body.pin || '', user)) {
      throw new svc.ServiceError(401, 'Nama atau PIN salah.');
    }
    const token = makeToken();
    db.prepare('INSERT INTO sessions (token, user_id, created_at) VALUES (?, ?, ?)')
      .run(token, user.id, new Date().toISOString());
    return sendJson(res, 200, { token, user: publicUser(user) });
  }

  const user = requireUser(db, req);

  if (route === 'me') return sendJson(res, 200, { user: publicUser(user) });
  if (route === 'users' && req.method === 'GET') {
    return sendJson(res, 200, db.prepare('SELECT id, name, role FROM users ORDER BY id').all());
  }
  if (route === 'users' && req.method === 'POST') {
    requireRole(user, ['manajemen']);
    if (!body.name || !ROLES.includes(body.role) || String(body.pin || '').length < 4) {
      throw new svc.ServiceError(400, 'Nama, peran, dan PIN minimal 4 digit wajib diisi.');
    }
    const pin = makePinRecord(body.pin);
    const info = db.prepare(`INSERT INTO users (name, role, pin_hash, pin_salt, created_at)
      VALUES (?, ?, ?, ?, ?)`).run(body.name, body.role, pin.hash, pin.salt, new Date().toISOString());
    svc.audit(db, user, 'user.create', `${body.name} ${body.role}`);
    return sendJson(res, 201, { id: info.lastInsertRowid, name: body.name, role: body.role });
  }
  if (route === 'dashboard') {
    const orders = db.prepare('SELECT status, COUNT(*) AS n FROM orders GROUP BY status').all();
    return sendJson(res, 200, {
      ordersByStatus: Object.fromEntries(orders.map((o) => [o.status, o.n])),
      workOrders: db.prepare('SELECT * FROM work_orders ORDER BY id DESC LIMIT 20').all(),
      notifications: db.prepare('SELECT * FROM notifications WHERE role = ? ORDER BY id DESC LIMIT 20').all(user.role),
    });
  }
  if (route === 'templates') return sendJson(res, 200, catalog.templates);
  if (route === 'sensors') {
    return sendJson(res, 200, { sensors: catalog.sensors, catalogue: catalog.catalogueSummary });
  }
  if (route === 'integrations') return sendJson(res, 200, catalog.integrations);
  if (route === 'audit') {
    requireRole(user, ['manajemen']);
    return sendJson(res, 200, db.prepare('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 100').all());
  }
  if (route === 'orders' && req.method === 'GET') {
    const rows = db.prepare('SELECT * FROM orders ORDER BY id DESC').all();
    return sendJson(res, 200, rows.map((o) => svc.orderView(db, user, o)));
  }
  if (route === 'orders' && req.method === 'POST') {
    requireRole(user, ['sales', 'manajemen']);
    return sendJson(res, 201, svc.createOrder(db, user, body));
  }

  let m;
  if ((m = route.match(/^orders\/(\d+)$/)) && req.method === 'GET') {
    return sendJson(res, 200, svc.orderView(db, user, svc.getOrder(db, Number(m[1]))));
  }
  if ((m = route.match(/^orders\/(\d+)\/quotes$/)) && req.method === 'POST') {
    requireRole(user, ['sales', 'manajemen']);
    return sendJson(res, 201, svc.createQuote(db, user, Number(m[1]), body));
  }
  if ((m = route.match(/^quotes\/(\d+)\/status$/)) && req.method === 'POST') {
    requireRole(user, ['sales', 'manajemen']);
    return sendJson(res, 200, svc.setQuoteStatus(db, user, Number(m[1]), body.status));
  }
  if ((m = route.match(/^orders\/(\d+)\/confirm$/)) && req.method === 'POST') {
    requireRole(user, ['sales', 'manajemen']);
    return sendJson(res, 200, svc.confirmOrder(db, user, Number(m[1])));
  }
  if ((m = route.match(/^work-orders\/(\d+)$/)) && req.method === 'POST') {
    return sendJson(res, 200, svc.updateWorkOrder(db, user, Number(m[1]), body));
  }
  if ((m = route.match(/^orders\/(\d+)\/qc$/)) && req.method === 'POST') {
    requireRole(user, ['manajemen', 'produksi', 'firmware']);
    return sendJson(res, 200, svc.recordQc(db, user, Number(m[1]), body));
  }
  if ((m = route.match(/^orders\/(\d+)\/shipments$/)) && req.method === 'POST') {
    requireRole(user, ['pengiriman', 'manajemen']);
    return sendJson(res, 200, svc.createShipment(db, user, Number(m[1]), body));
  }
  if ((m = route.match(/^orders\/(\d+)\/rush$/)) && req.method === 'POST') {
    requireRole(user, ['sales', 'manajemen']);
    return sendJson(res, 201, svc.createRush(db, user, Number(m[1]), body));
  }
  if ((m = route.match(/^rush\/(\d+)\/approve$/)) && req.method === 'POST') {
    return sendJson(res, 200, svc.approveRush(db, user, Number(m[1]), body.decision));
  }

  throw new svc.ServiceError(404, 'Endpoint tidak ditemukan.');
}

function serveClient(req, res, url) {
  const rel = url.pathname === '/' ? 'index.html' : url.pathname.slice(1);
  const file = path.normalize(path.join(CLIENT_DIR, rel));
  if (!file.startsWith(CLIENT_DIR) || !fs.existsSync(file) || fs.statSync(file).isDirectory()) {
    res.writeHead(404); return res.end('Tidak ditemukan.');
  }
  res.writeHead(200, { 'content-type': MIME[path.extname(file)] || 'text/plain' });
  fs.createReadStream(file).pipe(res);
}

function createServer(dbFile) {
  const db = openDatabase(dbFile);
  const server = http.createServer(async (req, res) => {
    const url = new URL(req.url, 'http://localhost');
    try {
      if (url.pathname.startsWith('/api/')) await handleApi(db, req, res, url);
      else serveClient(req, res, url);
    } catch (err) {
      sendJson(res, err.status || 500, { error: err.message || 'Kesalahan server.' });
    }
  });
  server.db = db;
  return server;
}

if (require.main === module) {
  const port = Number(process.env.PORT) || 3000;
  createServer().listen(port, () => console.log(`dst-manajemen-with-ai jalan di http://localhost:${port}`));
}

module.exports = { createServer };
