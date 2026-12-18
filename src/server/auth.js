'use strict';
const crypto = require('node:crypto');

const ROLES = ['manajemen', 'sales', 'firmware', 'produksi', 'pengiriman', 'atasan_sales', 'kepala_teknis'];

function hashPin(pin, salt) {
  return crypto.pbkdf2Sync(String(pin), salt, 120000, 32, 'sha256').toString('hex');
}

function makePinRecord(pin) {
  const salt = crypto.randomBytes(16).toString('hex');
  return { salt, hash: hashPin(pin, salt) };
}

function pinMatches(pin, user) {
  const candidate = Buffer.from(hashPin(pin, user.pin_salt), 'hex');
  const stored = Buffer.from(user.pin_hash, 'hex');
  return candidate.length === stored.length && crypto.timingSafeEqual(candidate, stored);
}

function makeToken() {
  return crypto.randomBytes(32).toString('hex');
}

module.exports = { ROLES, makePinRecord, pinMatches, makeToken };
