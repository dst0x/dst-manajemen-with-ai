'use strict';

// Template diambil dari contoh penawaran Mertani. Contoh aslinya tidak
// memuat harga, jadi harga selalu diisi Sales di lampiran komersial.
const templates = [
  {
    id: 'aptma', name: 'APTMA', family: 'APTMA',
    description: 'Pemantauan muka air tanah, curah hujan, dan tanah.',
    components: [
      ['Data logger', 'DT.MT.SPR'], ['Rainfall tipping bucket', 'MTI.RR.TB.BT.SS2'],
      ['Submersible level sensor', 'MTI.WL.SM.MC.L703'], ['Soil 3-in-1', 'MTI.AWS.INF.MEC10'],
      ['Solar panel 50 Wp', ''], ['MPPT 10 A IP67', ''], ['VRLA 12 V 18 Ah', ''],
      ['Panel box ABS dan tiang galvanis', ''], ['Mertani Software Platform', ''],
    ],
  },
  {
    id: 'bantar-gebang', name: 'Bantar Gebang', family: 'EWS',
    description: 'Inklinometer, CCTV, dan node sensor zona api TPA.',
    components: [
      ['Portable inclinometer', 'MTI.EWS.ER.M-EAN-26M'], ['CCTV PT 4MP', 'DS-2DE2C40MWG-E'],
      ['Sensor kualitas udara', 'MTI.AWS.SEN.SEN66'], ['Sensor CO', 'MTI.AWS.INF.DIGIGAS'],
      ['Solar panel 50 Wp', ''], ['MPPT', ''], ['VRLA 12 V 18 Ah', ''], ['Enclosure ABS IP66', ''],
    ],
  },
  {
    id: 'aglr-tipe-a', name: 'AGLR Tipe A', family: 'AGLR',
    description: 'Kualitas air, muka air tanah, dan debit.',
    components: [
      ['Data logger', 'DT.MT.SPR'], ['Submersible level sensor 50 m', 'MTI.WL.SM.HK.607'],
      ['Sensor klorida', 'ASX4130'], ['Sensor pH/suhu', 'DPH790'], ['Sensor ORP', 'DRH790'],
      ['Sensor TDS/EC', 'DEC790'], ['Sensor TSS', 'MLSS321'], ['Flowmeter', 'MTI.FL.HK.UF2000-B'],
      ['Multiparameter controller', 'MTI.WQMS.DRFN.MCC200'], ['Automatic brush cleaner', 'MTI.WQMS.VNS.ABC'],
      ['Solar panel 200 Wp x2', ''], ['MPPT 30 A', ''], ['VRLA 12 V 120 Ah x2', ''],
    ],
  },
];

// 17 sensor prioritas hasil ekstraksi datasheet. Tiga yang belum ada
// datasheet-nya dibiarkan kosong sesuai keputusan pemilik produk.
const sensors = [
  ['MACSENSOR L703', 'Level Air', 'MTI.WL.SM.MC.L703', '0-100 mH2O, RS485/SDI-12, IP68'],
  ['Holykell HPT607', 'Level Air', '', 'Level, protokol TERBARU'],
  ['Holykell HPT606', 'Level Air', '', 'Level, protokol TERBARU'],
  ['MACSENSOR L706', 'Level Air', '', 'Level sungai diameter 28 mm'],
  ['MACSENSOR L707', 'Level Air', '', 'Level sumur bor diameter 16 mm'],
  ['Rain gauge WS-601SS2', 'Cuaca', 'MTI.RR.TB.BT.SS2', 'Tipping bucket 0,2 mm'],
  ['Inklinometer EAN-26M', 'Tanah', 'MTI.EWS.ER.M-EAN-26M', 'MEMS, rentang +/-30 derajat'],
  ['DigiGas CO', 'Gas/Udara', 'MTI.AWS.INF.DIGIGAS', 'CO 0-2000 ppm'],
  ['pH DPH790', 'Kualitas Air', 'DPH790', 'pH dan suhu, RS485 Modbus'],
  ['EC/TDS DEC790', 'Kualitas Air', 'DEC790', 'EC/TDS, RS485 Modbus'],
  ['TSS MLSS321', 'Kualitas Air', 'MLSS321', 'TSS, RS485 Modbus'],
  ['Controller MCC200', 'Kualitas Air', 'MTI.WQMS.DRFN.MCC200', '1-8 kanal, Modbus RTU'],
  ['Flowmeter UF2000-B', 'Flow', 'MTI.FL.HK.UF2000-B', 'Akurasi +/-1%, Modbus/4-20 mA'],
  ['ORP DRH790', 'Kualitas Air', 'DRH790', 'Belum terverifikasi penuh'],
  ['Soil MEC10', 'Tanah', 'MTI.AWS.INF.MEC10', 'Belum ada datasheet'],
  ['SEN66', 'Gas/Udara', 'MTI.AWS.SEN.SEN66', 'Belum ada datasheet'],
  ['Klorida ASX4130', 'Kualitas Air', 'ASX4130', 'Belum ada datasheet'],
].map(([name, category, sku, note]) => ({ name, category, sku, note }));

const catalogueSummary = {
  totalFiles: 450,
  categories: { Cuaca: 142, 'Kualitas Air': 110, 'Level Air': 68, Tanah: 34, 'Gas/Udara': 29, Flow: 20, 'Non-sensor': 47 },
};

const integrations = [
  { id: 'drive', name: 'Google Drive datasheet', stage: 'A', connected: false },
  { id: 'notifikasi', name: 'WhatsApp/email', stage: 'A', connected: false },
  { id: 'platform', name: 'Platform Mertani', stage: 'B', connected: false },
  { id: 'keuangan', name: 'Keuangan', stage: 'C', connected: false },
];

module.exports = { templates, sensors, catalogueSummary, integrations };
