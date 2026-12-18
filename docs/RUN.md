# Menjalankan

Butuh PHP 8.2+, Composer, Node 20+, dan Rust stable untuk service.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Service Rust:

```bash
cd services/rush-estimator
cargo run --release
```

Port bawaan 8787, ubah lewat `RUSH_ESTIMATOR_PORT` di service dan
`RUSH_ESTIMATOR_URL` di `.env` Laravel.

Test:

```bash
php artisan test
cd services/rush-estimator && cargo test
```
