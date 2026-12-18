'use strict';
const test = require('node:test');
const assert = require('node:assert');
const { createServer } = require('../src/server/index');

let server;
let base;
const tokens = {};

async function call(path, { method = 'GET', role, body } = {}) {
  const res = await fetch(`${base}/api/${path}`, {
    method,
    headers: { 'content-type': 'application/json',
      authorization: role ? `Bearer ${tokens[role]}` : '' },
    body: body ? JSON.stringify(body) : undefined,
  });
  return { status: res.status, data: await res.json() };
}

test.before(async () => {
  server = createServer(':memory:');
  await new Promise((resolve) => server.listen(0, resolve));
  base = `http://127.0.0.1:${server.address().port}`;
});
test.after(() => server.close());

test('setup, akun divisi, dan login', async () => {
  const setup = await call('setup', { method: 'POST', body: { name: 'Dani', pin: '1234' } });
  assert.equal(setup.status, 201);
  tokens.manajemen = setup.data.token;
  for (const [name, role] of [['Sari', 'sales'], ['Fajar', 'firmware'], ['Putri', 'produksi'],
    ['Gilang', 'pengiriman'], ['Atas', 'atasan_sales'], ['Kepala', 'kepala_teknis']]) {
    const made = await call('users', { method: 'POST', role: 'manajemen',
      body: { name, role, pin: '1234' } });
    assert.equal(made.status, 201, role);
    const login = await call('login', { method: 'POST', body: { name, pin: '1234' } });
    tokens[role] = login.data.token;
  }
});

let orderId;
let quoteId;

test('order, penawaran, harga tersembunyi dari teknis', async () => {
  const order = await call('orders', { method: 'POST', role: 'sales', body: {
    client: 'Balai Air Tanah', site: 'Jawa Barat', family: 'AGLR',
    spec: { template: 'aglr-tipe-a', components: [['Data logger', 'DT.MT.SPR']] } } });
  assert.equal(order.status, 201);
  orderId = order.data.id;

  const quote = await call(`orders/${orderId}/quotes`, { method: 'POST', role: 'sales',
    body: { commercial: { price: 'Rp100.000.000', margin: '20%' } } });
  quoteId = quote.data.id;

  const asFirmware = await call(`orders/${orderId}`, { role: 'firmware' });
  assert.equal(asFirmware.data.quotes[0].commercial, null);
  const asSales = await call(`orders/${orderId}`, { role: 'sales' });
  assert.equal(asSales.data.quotes[0].commercial.price, 'Rp100.000.000');
});

test('konfirmasi membagi work order, QC terkunci, lalu lulus dan kirim', async () => {
  await call(`quotes/${quoteId}/status`, { method: 'POST', role: 'sales', body: { status: 'Terkirim' } });
  await call(`quotes/${quoteId}/status`, { method: 'POST', role: 'sales', body: { status: 'Disetujui' } });
  const confirmed = await call(`orders/${orderId}/confirm`, { method: 'POST', role: 'sales', body: {} });
  assert.equal(confirmed.data.workOrders.length, 2);

  const locked = await call(`orders/${orderId}/qc`, { method: 'POST', role: 'manajemen',
    body: { result: 'Lulus' } });
  assert.equal(locked.status, 400);

  const [firmware, produksi] = confirmed.data.workOrders
    .sort((a, b) => a.division.localeCompare(b.division));
  const waiting = await call(`work-orders/${produksi.id}`, { method: 'POST', role: 'produksi',
    body: { status: 'Menunggu Komponen', progress: 40 } });
  assert.equal(waiting.status, 400);

  await call(`work-orders/${firmware.id}`, { method: 'POST', role: 'firmware',
    body: { status: 'Selesai', progress: 100 } });
  const stillLocked = await call(`orders/${orderId}/qc`, { method: 'POST', role: 'manajemen',
    body: { result: 'Lulus' } });
  assert.equal(stillLocked.status, 400);

  await call(`work-orders/${produksi.id}`, { method: 'POST', role: 'produksi',
    body: { status: 'Selesai', progress: 100 } });
  const qc = await call(`orders/${orderId}/qc`, { method: 'POST', role: 'manajemen',
    body: { result: 'Lulus' } });
  assert.equal(qc.data.status, 'Siap Kirim');

  const shipped = await call(`orders/${orderId}/shipments`, { method: 'POST', role: 'pengiriman',
    body: { schedule: '2026-12-22', handover: 'Diterima klien', warrantyUntil: '2027-12-22' } });
  assert.equal(shipped.data.status, 'Dalam Pengiriman');
});

test('percepatan butuh persetujuan bersama', async () => {
  const order = await call('orders', { method: 'POST', role: 'sales',
    body: { client: 'Klien B', spec: {} } });
  const id = order.data.id;
  const quote = await call(`orders/${id}/quotes`, { method: 'POST', role: 'sales',
    body: { commercial: { price: 'Rp1' } } });
  await call(`quotes/${quote.data.id}/status`, { method: 'POST', role: 'sales', body: { status: 'Disetujui' } });
  const confirmed = await call(`orders/${id}/confirm`, { method: 'POST', role: 'sales', body: {} });
  const firmware = confirmed.data.workOrders.find((w) => w.division === 'firmware');
  await call(`work-orders/${firmware.id}`, { method: 'POST', role: 'firmware',
    body: { status: 'Berjalan', progress: 50 } });

  const rush = await call(`orders/${id}/rush`, { method: 'POST', role: 'sales',
    body: { reason: 'Klien minta maju', requestedDate: '2026-12-24' } });
  assert.equal(rush.status, 201);
  assert.equal(rush.data.estimate.bottleneck, 'produksi');

  const one = await call(`rush/${rush.data.id}/approve`, { method: 'POST', role: 'atasan_sales',
    body: { decision: 'sanggup' } });
  assert.equal(one.data.approved, false);
  const both = await call(`rush/${rush.data.id}/approve`, { method: 'POST', role: 'kepala_teknis',
    body: { decision: 'bersyarat' } });
  assert.equal(both.data.approved, true);
});

test('sensor dan integrasi apa adanya', async () => {
  const sensors = await call('sensors', { role: 'sales' });
  assert.equal(sensors.data.sensors.length, 17);
  assert.equal(sensors.data.catalogue.totalFiles, 450);
  const integrations = await call('integrations', { role: 'sales' });
  assert.ok(integrations.data.every((i) => i.connected === false));
});
