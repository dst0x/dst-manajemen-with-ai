'use strict';

const ORDER_STATUSES = ['Menunggu Konfirmasi', 'Terbagi ke Teknis', 'Dalam Produksi', 'QC', 'Siap Kirim', 'Dalam Pengiriman', 'Selesai'];
const QUOTE_STATUSES = ['Draft', 'Terkirim', 'Negosiasi', 'Disetujui', 'Ditolak'];
const WORK_STATUSES = ['Belum Dimulai', 'Berjalan', 'Menunggu Komponen', 'Terkendala', 'Selesai'];

const now = () => new Date().toISOString();

class ServiceError extends Error {
  constructor(status, message) { super(message); this.status = status; }
}

function fail(status, message) { throw new ServiceError(status, message); }

function audit(db, actor, action, detail) {
  db.prepare('INSERT INTO audit_logs (actor, action, detail, created_at) VALUES (?, ?, ?, ?)')
    .run(actor.name, action, detail || '', now());
}

function notify(db, role, message) {
  db.prepare('INSERT INTO notifications (role, message, created_at) VALUES (?, ?, ?)')
    .run(role, message, now());
}

function canSeeCommercial(user) {
  return user.role === 'sales' || user.role === 'manajemen';
}

function orderView(db, user, order) {
  const quotes = db.prepare('SELECT * FROM quotes WHERE order_id = ? ORDER BY version').all(order.id)
    .map((q) => ({
      ...q,
      commercial: canSeeCommercial(user) ? JSON.parse(q.commercial) : null,
    }));
  return {
    ...order,
    spec: JSON.parse(order.spec),
    quotes,
    workOrders: db.prepare('SELECT * FROM work_orders WHERE order_id = ? ORDER BY division').all(order.id),
    qc: db.prepare('SELECT * FROM qc_records WHERE order_id = ? ORDER BY id').all(order.id),
    shipments: db.prepare('SELECT * FROM shipments WHERE order_id = ? ORDER BY id').all(order.id),
    rush: db.prepare('SELECT * FROM rush_requests WHERE order_id = ? ORDER BY id').all(order.id)
      .map((r) => ({ ...r, estimate: JSON.parse(r.estimate) })),
  };
}

function getOrder(db, id) {
  const order = db.prepare('SELECT * FROM orders WHERE id = ?').get(id);
  if (!order) fail(404, 'Order tidak ditemukan.');
  return order;
}

function createOrder(db, user, body) {
  if (!body.client) fail(400, 'Nama klien wajib diisi.');
  const count = db.prepare('SELECT COUNT(*) AS n FROM orders').get().n;
  const code = `ORD-${String(count + 1).padStart(4, '0')}`;
  const info = db.prepare(`INSERT INTO orders
    (code, client, site, family, target_date, spec, status, created_by, created_at)
    VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi', ?, ?)`)
    .run(code, body.client, body.site || '', body.family || '', body.targetDate || '',
      JSON.stringify(body.spec || {}), user.id, now());
  audit(db, user, 'order.create', code);
  return orderView(db, user, getOrder(db, info.lastInsertRowid));
}

function createQuote(db, user, orderId, body) {
  getOrder(db, orderId);
  const last = db.prepare('SELECT MAX(version) AS v FROM quotes WHERE order_id = ?').get(orderId).v || 0;
  const info = db.prepare(`INSERT INTO quotes
    (order_id, version, status, commercial, created_by, created_at)
    VALUES (?, ?, 'Draft', ?, ?, ?)`)
    .run(orderId, last + 1, JSON.stringify(body.commercial || {}), user.id, now());
  audit(db, user, 'quote.create', `order ${orderId} versi ${last + 1}`);
  return db.prepare('SELECT * FROM quotes WHERE id = ?').get(info.lastInsertRowid);
}

function setQuoteStatus(db, user, quoteId, status) {
  if (!QUOTE_STATUSES.includes(status)) fail(400, 'Status penawaran tidak dikenal.');
  const quote = db.prepare('SELECT * FROM quotes WHERE id = ?').get(quoteId);
  if (!quote) fail(404, 'Penawaran tidak ditemukan.');
  // Penawaran tanpa lampiran komersial tidak boleh terkirim ke klien.
  if (status === 'Terkirim') {
    const commercial = JSON.parse(quote.commercial);
    if (!commercial.price) fail(400, 'Isi harga di lampiran komersial sebelum penawaran dikirim.');
  }
  db.prepare('UPDATE quotes SET status = ? WHERE id = ?').run(status, quoteId);
  audit(db, user, 'quote.status', `${quoteId} ${status}`);
  return orderView(db, user, getOrder(db, quote.order_id));
}

function confirmOrder(db, user, orderId) {
  const order = getOrder(db, orderId);
  const approved = db.prepare("SELECT id FROM quotes WHERE order_id = ? AND status = 'Disetujui'").get(orderId);
  if (!approved) fail(400, 'Penawaran harus disetujui klien dulu.');
  for (const division of ['firmware', 'produksi']) {
    db.prepare(`INSERT OR IGNORE INTO work_orders (order_id, division, updated_at)
      VALUES (?, ?, ?)`).run(orderId, division, now());
    notify(db, division, `Work order baru untuk ${order.code} (${order.client}).`);
  }
  db.prepare("UPDATE orders SET status = 'Terbagi ke Teknis' WHERE id = ?").run(orderId);
  audit(db, user, 'order.confirm', order.code);
  return orderView(db, user, getOrder(db, orderId));
}

function updateWorkOrder(db, user, workOrderId, body) {
  const wo = db.prepare('SELECT * FROM work_orders WHERE id = ?').get(workOrderId);
  if (!wo) fail(404, 'Work order tidak ditemukan.');
  if (user.role !== wo.division && user.role !== 'manajemen') {
    fail(403, 'Hanya divisi pemilik work order yang bisa mengubah statusnya.');
  }
  if (!WORK_STATUSES.includes(body.status)) fail(400, 'Status work order tidak dikenal.');
  if (body.status === 'Menunggu Komponen' && (!body.component || !body.componentEta)) {
    fail(400, 'Status Menunggu Komponen wajib menyebut komponen dan estimasi kedatangan.');
  }
  if (body.status === 'Terkendala' && !body.note) {
    fail(400, 'Status Terkendala wajib menyebut alasannya.');
  }
  const progress = body.status === 'Selesai' ? 100 : Math.max(0, Math.min(100, Number(body.progress) || 0));
  db.prepare(`UPDATE work_orders SET status = ?, progress = ?, note = ?,
    component = ?, component_eta = ?, updated_at = ? WHERE id = ?`)
    .run(body.status, progress, body.note || '', body.component || '',
      body.componentEta || '', now(), workOrderId);
  const order = getOrder(db, wo.order_id);
  const both = db.prepare('SELECT status FROM work_orders WHERE order_id = ?').all(wo.order_id);
  if (both.length === 2 && both.every((w) => w.status === 'Selesai')) {
    db.prepare("UPDATE orders SET status = 'QC' WHERE id = ?").run(wo.order_id);
    notify(db, 'manajemen', `${order.code} masuk QC, Firmware dan Produksi selesai.`);
  } else if (order.status === 'Terbagi ke Teknis') {
    db.prepare("UPDATE orders SET status = 'Dalam Produksi' WHERE id = ?").run(wo.order_id);
  }
  audit(db, user, 'work_order.update', `${wo.division} ${body.status} ${progress}%`);
  return orderView(db, user, getOrder(db, wo.order_id));
}

function recordQc(db, user, orderId, body) {
  const order = getOrder(db, orderId);
  const both = db.prepare('SELECT * FROM work_orders WHERE order_id = ?').all(orderId);
  // QC gabungan: gerbang ini yang menjaga unit tidak lolos sebelum
  // firmware dan produksi sama-sama selesai.
  if (both.length !== 2 || !both.every((w) => w.status === 'Selesai')) {
    fail(400, 'QC terkunci sampai Firmware dan Produksi sama-sama selesai.');
  }
  if (!['Lulus', 'Gagal'].includes(body.result)) fail(400, 'Hasil QC harus Lulus atau Gagal.');
  if (body.result === 'Gagal' && !['firmware', 'produksi'].includes(body.targetDivision)) {
    fail(400, 'QC gagal wajib menyebut divisi tujuan perbaikan.');
  }
  db.prepare(`INSERT INTO qc_records (order_id, result, target_division, note, created_by, created_at)
    VALUES (?, ?, ?, ?, ?, ?)`)
    .run(orderId, body.result, body.targetDivision || '', body.note || '', user.id, now());
  if (body.result === 'Lulus') {
    db.prepare("UPDATE orders SET status = 'Siap Kirim' WHERE id = ?").run(orderId);
    notify(db, 'pengiriman', `${order.code} lulus QC dan siap kirim.`);
  } else {
    db.prepare("UPDATE work_orders SET status = 'Berjalan', progress = 90 WHERE order_id = ? AND division = ?")
      .run(orderId, body.targetDivision);
    db.prepare("UPDATE orders SET status = 'Dalam Produksi' WHERE id = ?").run(orderId);
    notify(db, body.targetDivision, `${order.code} gagal QC: ${body.note || 'perlu perbaikan'}.`);
  }
  audit(db, user, 'qc.record', `${order.code} ${body.result}`);
  return orderView(db, user, getOrder(db, orderId));
}

function createShipment(db, user, orderId, body) {
  const order = getOrder(db, orderId);
  if (!['Siap Kirim', 'Dalam Pengiriman'].includes(order.status)) {
    fail(400, 'Pengiriman hanya untuk order yang sudah Siap Kirim.');
  }
  db.prepare(`INSERT INTO shipments
    (order_id, schedule, document_note, handover, warranty_until, status, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?)`)
    .run(orderId, body.schedule || '', body.documentNote || '', body.handover || '',
      body.warrantyUntil || '', body.status || 'Dalam Pengiriman', now());
  db.prepare('UPDATE orders SET status = ? WHERE id = ?')
    .run(body.status === 'Selesai' ? 'Selesai' : 'Dalam Pengiriman', orderId);
  audit(db, user, 'shipment.create', order.code);
  return orderView(db, user, getOrder(db, orderId));
}

// Estimasi percepatan dari progres terakhir. Angka ini bahan keputusan
// manusia, bukan janji tanggal ke klien.
function estimateRush(db, orderId) {
  const rows = db.prepare('SELECT * FROM work_orders WHERE order_id = ?').all(orderId);
  if (rows.length === 0) fail(400, 'Order belum terbagi ke Firmware dan Produksi.');
  const slowest = rows.reduce((a, b) => (a.progress <= b.progress ? a : b));
  const remaining = 100 - slowest.progress;
  const days = remaining === 0 ? 0 : Math.max(1, Math.ceil(remaining / 25));
  const stale = rows.some((r) => Date.now() - Date.parse(r.updated_at) > 24 * 3600 * 1000);
  return {
    bottleneck: slowest.division,
    bottleneckStatus: slowest.status,
    progress: Object.fromEntries(rows.map((r) => [r.division, r.progress])),
    estimatedDays: days,
    staleData: stale,
    note: stale
      ? 'Estimasi dari data lama, minta update progres sebelum dipakai ke klien.'
      : 'Estimasi dari progres terakhir.',
  };
}

function createRush(db, user, orderId, body) {
  const order = getOrder(db, orderId);
  if (!body.reason) fail(400, 'Alasan percepatan wajib diisi.');
  const estimate = estimateRush(db, orderId);
  const info = db.prepare(`INSERT INTO rush_requests
    (order_id, reason, requested_date, estimate, created_by, created_at)
    VALUES (?, ?, ?, ?, ?, ?)`)
    .run(orderId, body.reason, body.requestedDate || '', JSON.stringify(estimate), user.id, now());
  for (const role of ['atasan_sales', 'kepala_teknis', 'firmware', 'produksi']) {
    notify(db, role, `Permintaan percepatan ${order.code}: bottleneck ${estimate.bottleneck}, estimasi ${estimate.estimatedDays} hari.`);
  }
  audit(db, user, 'rush.create', order.code);
  return { id: info.lastInsertRowid, estimate };
}

function approveRush(db, user, rushId, decision) {
  const rush = db.prepare('SELECT * FROM rush_requests WHERE id = ?').get(rushId);
  if (!rush) fail(404, 'Permintaan percepatan tidak ditemukan.');
  const column = user.role === 'atasan_sales' ? 'sales_lead_approval'
    : user.role === 'kepala_teknis' ? 'tech_lead_approval' : null;
  if (!column) fail(403, 'Persetujuan percepatan hanya atasan Sales dan kepala divisi teknis.');
  if (!['sanggup', 'bersyarat', 'tidak'].includes(decision)) fail(400, 'Keputusan tidak dikenal.');
  db.prepare(`UPDATE rush_requests SET ${column} = ? WHERE id = ?`).run(decision, rushId);
  audit(db, user, 'rush.approve', `${rushId} ${user.role} ${decision}`);
  const updated = db.prepare('SELECT * FROM rush_requests WHERE id = ?').get(rushId);
  return {
    ...updated,
    estimate: JSON.parse(updated.estimate),
    // Prioritas hanya bergerak bila dua-duanya setuju.
    approved: ['sanggup', 'bersyarat'].includes(updated.sales_lead_approval)
      && ['sanggup', 'bersyarat'].includes(updated.tech_lead_approval),
  };
}

module.exports = {
  ORDER_STATUSES, QUOTE_STATUSES, WORK_STATUSES, ServiceError, audit, notify,
  orderView, getOrder, createOrder, createQuote, setQuoteStatus, confirmOrder,
  updateWorkOrder, recordQc, createShipment, createRush, approveRush,
};
