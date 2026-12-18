import { api, setToken, esc } from './api.js';

const root = document.getElementById('app');
let me = null;
let view = 'dashboard';
let selectedOrder = null;

const ROLE_LABEL = {
  manajemen: 'Manajemen', sales: 'Sales', firmware: 'Firmware', produksi: 'Produksi',
  pengiriman: 'Pengiriman', atasan_sales: 'Atasan Sales', kepala_teknis: 'Kepala Divisi Teknis',
};
const WORK_STATUSES = ['Belum Dimulai', 'Berjalan', 'Menunggu Komponen', 'Terkendala', 'Selesai'];

function fail(err) { alert(err.message); }

async function boot() {
  const { needsSetup } = await api('bootstrap');
  if (needsSetup) return authView(true);
  try {
    me = (await api('me')).user;
    return shell();
  } catch { return authView(false); }
}

function authView(setup) {
  root.innerHTML = `<div class="auth"><div class="card">
    <h1>${setup ? 'Buat akun Manajemen' : 'Masuk'}</h1>
    <p class="muted">${setup
      ? 'Akun pertama adalah Manajemen. Akun divisi dibuat setelah masuk.'
      : 'Manajemen Internal Mertani'}</p>
    <label>Nama</label><input id="name" autocomplete="username">
    <label>PIN</label><input id="pin" type="password" inputmode="numeric">
    <button id="go">${setup ? 'Buat akun' : 'Masuk'}</button>
    <p class="error" id="err"></p></div></div>`;
  document.getElementById('go').onclick = async () => {
    try {
      const out = await api(setup ? 'setup' : 'login', {
        method: 'POST',
        body: { name: document.getElementById('name').value, pin: document.getElementById('pin').value },
      });
      setToken(out.token); me = out.user; shell();
    } catch (err) { document.getElementById('err').textContent = err.message; }
  };
}

function shell() {
  const items = [['dashboard', 'Dashboard'], ['orders', 'Order'], ['sensors', 'Master Sensor'],
    ['integrations', 'Integrasi']];
  if (me.role === 'manajemen') items.push(['users', 'Pengguna'], ['audit', 'Audit']);
  root.innerHTML = `<div class="layout">
    <aside class="sidebar"><h1>Mertani Internal</h1>
      <p class="who">${esc(me.name)} · ${ROLE_LABEL[me.role]}</p>
      <nav class="nav">${items.map(([id, label]) =>
        `<button data-view="${id}" class="${view === id ? 'active' : ''}">${label}</button>`).join('')}
      </nav><button class="ghost" id="out">Keluar</button></aside>
    <main id="main">Memuat…</main></div>`;
  root.querySelectorAll('[data-view]').forEach((b) => {
    b.onclick = () => { view = b.dataset.view; selectedOrder = null; shell(); };
  });
  document.getElementById('out').onclick = () => { setToken(''); me = null; authView(false); };
  ({ dashboard: dashboardView, orders: ordersView, sensors: sensorsView,
     integrations: integrationsView, users: usersView, audit: auditView }[view])()
    .catch(fail);
}

async function dashboardView() {
  const data = await api('dashboard');
  const cards = Object.entries(data.ordersByStatus)
    .map(([status, n]) => `<div class="card"><div class="muted">${esc(status)}</div><div class="big">${n}</div></div>`)
    .join('') || '<div class="card">Belum ada order.</div>';
  document.getElementById('main').innerHTML = `<h2>Dashboard</h2><div class="grid">${cards}</div>
    <div class="card"><h3>Notifikasi</h3>${data.notifications.length
      ? data.notifications.map((n) => `<p>${esc(n.message)}</p>`).join('')
      : '<p class="muted">Tidak ada notifikasi.</p>'}</div>`;
}

async function ordersView() {
  if (selectedOrder) return orderDetailView(selectedOrder);
  const [orders, templates] = await Promise.all([api('orders'), api('templates')]);
  const canCreate = ['sales', 'manajemen'].includes(me.role);
  document.getElementById('main').innerHTML = `<h2>Order</h2>
    ${orders.map((o) => `<div class="card row" style="justify-content:space-between">
      <div><strong>${esc(o.code)}</strong> ${esc(o.client)} <span class="muted">${esc(o.site)}</span></div>
      <div class="row"><span class="chip">${esc(o.status)}</span>
      <button class="ghost" data-open="${o.id}">Buka</button></div></div>`).join('')
      || '<div class="card">Belum ada order.</div>'}
    ${canCreate ? `<div class="card"><h3>Order baru</h3>
      <label>Klien</label><input id="client">
      <label>Lokasi</label><input id="site">
      <label>Template</label><select id="template">${templates.map((t) =>
        `<option value="${t.id}">${esc(t.name)} — ${esc(t.description)}</option>`).join('')}</select>
      <label>Target kirim</label><input id="target" type="date">
      <label>Permintaan khusus</label><textarea id="custom"></textarea>
      <button id="create">Simpan order</button></div>` : ''}`;
  root.querySelectorAll('[data-open]').forEach((b) => {
    b.onclick = () => { selectedOrder = Number(b.dataset.open); ordersView().catch(fail); };
  });
  const create = document.getElementById('create');
  if (create) create.onclick = async () => {
    const template = templates.find((t) => t.id === document.getElementById('template').value);
    try {
      const order = await api('orders', { method: 'POST', body: {
        client: document.getElementById('client').value,
        site: document.getElementById('site').value,
        family: template.family,
        targetDate: document.getElementById('target').value,
        spec: { template: template.id, components: template.components,
          custom: document.getElementById('custom').value },
      } });
      selectedOrder = order.id; ordersView();
    } catch (err) { fail(err); }
  };
}

async function orderDetailView(id) {
  const o = await api(`orders/${id}`);
  const components = (o.spec.components || [])
    .map(([name, sku]) => `<tr><td>${esc(name)}</td><td class="muted">${esc(sku)}</td></tr>`).join('');
  const quotes = o.quotes.map((q) => `<div class="card">
      <strong>Penawaran v${q.version}</strong> <span class="chip">${esc(q.status)}</span>
      ${q.commercial ? `<p class="muted">Harga: ${esc(q.commercial.price || '-')} ·
        Margin: ${esc(q.commercial.margin || '-')} · Syarat: ${esc(q.commercial.terms || '-')}</p>`
        : '<p class="muted">Lampiran komersial hanya untuk Sales dan Manajemen.</p>'}
      <div class="row">${['Terkirim', 'Negosiasi', 'Disetujui', 'Ditolak'].map((s) =>
        `<button class="ghost" data-quote="${q.id}" data-status="${s}">${s}</button>`).join('')}</div>
    </div>`).join('');
  const work = o.workOrders.map((w) => `<div class="card">
      <strong>${ROLE_LABEL[w.division]}</strong> <span class="chip">${esc(w.status)}</span>
      <p class="muted">Progres ${w.progress}% ${esc(w.note)}</p>
      <div class="row"><select id="ws-${w.id}">${WORK_STATUSES.map((s) =>
        `<option ${s === w.status ? 'selected' : ''}>${s}</option>`).join('')}</select>
      <input id="wp-${w.id}" type="number" min="0" max="100" value="${w.progress}" style="width:90px">
      <button data-wo="${w.id}">Simpan</button></div>
      <label>Komponen ditunggu / alasan kendala</label>
      <input id="wn-${w.id}" placeholder="Nama komponen atau alasan">
      <label>Estimasi komponen datang</label><input id="we-${w.id}" type="date"></div>`).join('');
  document.getElementById('main').innerHTML = `
    <button class="ghost" id="back">Kembali</button>
    <h2>${esc(o.code)} · ${esc(o.client)}</h2>
    <p><span class="chip">${esc(o.status)}</span> <span class="muted">${esc(o.site)} · target ${esc(o.target_date)}</span></p>
    <div class="card"><h3>Spesifikasi</h3><table>${components}</table>
      ${o.spec.custom ? `<p class="muted">Khusus: ${esc(o.spec.custom)}</p>` : ''}</div>
    <h3>Penawaran</h3>${quotes || '<div class="card">Belum ada penawaran.</div>'}
    ${['sales', 'manajemen'].includes(me.role) ? `<div class="card"><h3>Penawaran baru</h3>
      <label>Harga</label><input id="price"><label>Margin</label><input id="margin">
      <label>Syarat</label><input id="terms"><button id="quote">Buat versi baru</button>
      <button class="ghost" id="confirm">Konfirmasi klien, bagi ke teknis</button></div>` : ''}
    <h3>Work order</h3>${work || '<div class="card">Belum terbagi ke teknis.</div>'}
    <div class="card"><h3>QC gabungan</h3>
      <p class="muted">Terkunci sampai Firmware dan Produksi sama-sama selesai.</p>
      <div class="row"><button id="qc-pass">Lulus</button>
      <select id="qc-target"><option value="firmware">Kembali ke Firmware</option>
      <option value="produksi">Kembali ke Produksi</option></select>
      <button class="ghost" id="qc-fail">Gagal</button></div>
      ${o.qc.map((q) => `<p>${esc(q.result)} ${esc(q.note)}</p>`).join('')}</div>
    <div class="card"><h3>Pengiriman</h3>
      ${o.shipments.map((s) => `<p>${esc(s.status)} · ${esc(s.schedule)} · garansi ${esc(s.warranty_until)}</p>`).join('')}
      <label>Jadwal</label><input id="ship-date" type="date">
      <label>Serah terima</label><input id="handover">
      <label>Garansi sampai</label><input id="warranty" type="date">
      <button id="ship">Catat pengiriman</button></div>
    <div class="card"><h3>Percepatan</h3>
      ${o.rush.map((r) => `<p>${esc(r.reason)} — bottleneck ${esc(r.estimate.bottleneck)},
        estimasi ${r.estimate.estimatedDays} hari. ${esc(r.estimate.note)}
        <br><span class="muted">Atasan Sales: ${esc(r.sales_lead_approval || 'menunggu')} ·
        Kepala teknis: ${esc(r.tech_lead_approval || 'menunggu')}</span>
        <span class="row"><button class="ghost" data-rush="${r.id}" data-d="sanggup">Sanggup</button>
        <button class="ghost" data-rush="${r.id}" data-d="bersyarat">Bersyarat</button>
        <button class="ghost" data-rush="${r.id}" data-d="tidak">Tidak</button></span></p>`).join('')}
      <label>Alasan</label><input id="rush-reason">
      <label>Tanggal diminta</label><input id="rush-date" type="date">
      <button id="rush">Minta percepatan</button></div>`;

  const reload = () => orderDetailView(id).catch(fail);
  document.getElementById('back').onclick = () => { selectedOrder = null; ordersView().catch(fail); };
  root.querySelectorAll('[data-quote]').forEach((b) => {
    b.onclick = () => api(`quotes/${b.dataset.quote}/status`,
      { method: 'POST', body: { status: b.dataset.status } }).then(reload, fail);
  });
  const quoteBtn = document.getElementById('quote');
  if (quoteBtn) quoteBtn.onclick = () => api(`orders/${id}/quotes`, { method: 'POST', body: {
    commercial: { price: document.getElementById('price').value,
      margin: document.getElementById('margin').value,
      terms: document.getElementById('terms').value } } }).then(reload, fail);
  const confirmBtn = document.getElementById('confirm');
  if (confirmBtn) confirmBtn.onclick = () =>
    api(`orders/${id}/confirm`, { method: 'POST', body: {} }).then(reload, fail);
  root.querySelectorAll('[data-wo]').forEach((b) => {
    b.onclick = () => {
      const wid = b.dataset.wo;
      const status = document.getElementById(`ws-${wid}`).value;
      const note = document.getElementById(`wn-${wid}`).value;
      api(`work-orders/${wid}`, { method: 'POST', body: {
        status, progress: document.getElementById(`wp-${wid}`).value,
        note, component: note, componentEta: document.getElementById(`we-${wid}`).value,
      } }).then(reload, fail);
    };
  });
  document.getElementById('qc-pass').onclick = () =>
    api(`orders/${id}/qc`, { method: 'POST', body: { result: 'Lulus' } }).then(reload, fail);
  document.getElementById('qc-fail').onclick = () =>
    api(`orders/${id}/qc`, { method: 'POST', body: { result: 'Gagal',
      targetDivision: document.getElementById('qc-target').value,
      note: 'Perlu perbaikan.' } }).then(reload, fail);
  document.getElementById('ship').onclick = () =>
    api(`orders/${id}/shipments`, { method: 'POST', body: {
      schedule: document.getElementById('ship-date').value,
      handover: document.getElementById('handover').value,
      warrantyUntil: document.getElementById('warranty').value,
    } }).then(reload, fail);
  document.getElementById('rush').onclick = () =>
    api(`orders/${id}/rush`, { method: 'POST', body: {
      reason: document.getElementById('rush-reason').value,
      requestedDate: document.getElementById('rush-date').value,
    } }).then(reload, fail);
  root.querySelectorAll('[data-rush]').forEach((b) => {
    b.onclick = () => api(`rush/${b.dataset.rush}/approve`,
      { method: 'POST', body: { decision: b.dataset.d } }).then(reload, fail);
  });
}

async function sensorsView() {
  const data = await api('sensors');
  document.getElementById('main').innerHTML = `<h2>Master Sensor</h2>
    <p class="muted">Katalog Drive ${data.catalogue.totalFiles} file:
    ${Object.entries(data.catalogue.categories).map(([k, v]) => `${k} ${v}`).join(' · ')}</p>
    <div class="grid">${data.sensors.map((s) => `<div class="card">
      <strong>${esc(s.name)}</strong><p class="muted">${esc(s.category)} · ${esc(s.sku)}</p>
      <p>${esc(s.note)}</p></div>`).join('')}</div>`;
}

async function integrationsView() {
  const rows = await api('integrations');
  document.getElementById('main').innerHTML = `<h2>Integrasi</h2>
    ${rows.map((r) => `<div class="card row" style="justify-content:space-between">
      <div><strong>${esc(r.name)}</strong><div class="muted">Tahap ${r.stage}</div></div>
      <span class="chip">${r.connected ? 'Terhubung' : 'Belum terhubung'}</span></div>`).join('')}
    <p class="muted">Kredensial API belum tersedia, jadi statusnya belum terhubung.</p>`;
}

async function usersView() {
  const users = await api('users');
  document.getElementById('main').innerHTML = `<h2>Pengguna</h2>
    ${users.map((u) => `<div class="card">${esc(u.name)} <span class="muted">${ROLE_LABEL[u.role]}</span></div>`).join('')}
    <div class="card"><h3>Akun divisi baru</h3>
      <label>Nama</label><input id="uname">
      <label>Peran</label><select id="urole">${Object.entries(ROLE_LABEL)
        .map(([id, label]) => `<option value="${id}">${label}</option>`).join('')}</select>
      <label>PIN</label><input id="upin" type="password" inputmode="numeric">
      <button id="ucreate">Buat akun</button></div>`;
  document.getElementById('ucreate').onclick = () => api('users', { method: 'POST', body: {
    name: document.getElementById('uname').value,
    role: document.getElementById('urole').value,
    pin: document.getElementById('upin').value,
  } }).then(() => usersView(), fail);
}

async function auditView() {
  const rows = await api('audit');
  document.getElementById('main').innerHTML = `<h2>Audit</h2><div class="card">
    ${rows.map((r) => `<p>${esc(r.created_at)} · ${esc(r.actor)} · ${esc(r.action)} ${esc(r.detail)}</p>`).join('')
      || '<p class="muted">Belum ada catatan.</p>'}</div>`;
}

boot().catch(fail);
