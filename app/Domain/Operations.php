<?php
namespace App\Domain;

use App\Models\{AuditLog, DivisionNotification, Order, Quote, RushRequest, User, WorkOrder};
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class Operations
{
    public const WORK_STATUSES = ['Belum Dimulai','Berjalan','Menunggu Komponen','Terkendala','Selesai'];
    public const QUOTE_STATUSES = ['Draft','Terkirim','Negosiasi','Disetujui','Ditolak'];
    public const ROLES = ['manajemen','sales','firmware','produksi','pengiriman','atasan_sales','kepala_teknis'];

    public static function audit(User $actor, string $action, string $detail = ''): void
    {
        AuditLog::create(['actor' => $actor->name, 'action' => $action, 'detail' => $detail]);
    }

    public static function notify(string $role, string $message): void
    {
        DivisionNotification::create(['role' => $role, 'message' => $message]);
    }

    public static function seesCommercial(User $user): bool
    {
        // Harga dan margin hanya untuk Sales dan Manajemen, dipotong di server.
        return in_array($user->role, ['sales','manajemen'], true);
    }

    public static function createOrder(User $user, array $input): Order
    {
        $code = 'ORD-'.str_pad((string) (Order::count() + 1), 4, '0', STR_PAD_LEFT);
        $order = Order::create([
            'code' => $code, 'client' => $input['client'], 'site' => $input['site'] ?? null,
            'family' => $input['family'] ?? null, 'target_date' => $input['target_date'] ?? null,
            'spec' => $input['spec'] ?? [], 'created_by' => $user->id,
        ]);
        self::audit($user, 'order.create', $code);
        return $order;
    }

    public static function addQuote(User $user, Order $order, array $commercial): Quote
    {
        $version = (int) $order->quotes()->max('version') + 1;
        $quote = $order->quotes()->create([
            'version' => $version, 'commercial' => $commercial, 'created_by' => $user->id,
        ]);
        self::audit($user, 'quote.create', "{$order->code} versi {$version}");
        return $quote;
    }

    public static function setQuoteStatus(User $user, Quote $quote, string $status): void
    {
        if (! in_array($status, self::QUOTE_STATUSES, true)) {
            throw new InvalidArgumentException('Status penawaran tidak dikenal.');
        }
        // Penawaran tanpa harga tidak boleh terkirim ke klien.
        if ($status === 'Terkirim' && empty($quote->commercial['price'] ?? null)) {
            throw new InvalidArgumentException('Isi harga di lampiran komersial sebelum penawaran dikirim.');
        }
        $quote->update(['status' => $status]);
        self::audit($user, 'quote.status', "{$quote->order->code} {$status}");
    }

    public static function confirmOrder(User $user, Order $order): void
    {
        if (! $order->quotes()->where('status', 'Disetujui')->exists()) {
            throw new InvalidArgumentException('Penawaran harus disetujui klien dulu.');
        }
        foreach (['firmware','produksi'] as $division) {
            $order->workOrders()->firstOrCreate(['division' => $division]);
            self::notify($division, "Work order baru untuk {$order->code} ({$order->client}).");
        }
        $order->update(['status' => 'Terbagi ke Teknis']);
        self::audit($user, 'order.confirm', $order->code);
    }

    public static function updateWorkOrder(User $user, WorkOrder $work, array $input): void
    {
        if ($user->role !== $work->division && $user->role !== 'manajemen') {
            throw new InvalidArgumentException('Hanya divisi pemilik work order yang bisa mengubah statusnya.');
        }
        $status = $input['status'];
        if (! in_array($status, self::WORK_STATUSES, true)) {
            throw new InvalidArgumentException('Status work order tidak dikenal.');
        }
        if ($status === 'Menunggu Komponen' && (empty($input['component']) || empty($input['component_eta']))) {
            throw new InvalidArgumentException('Menunggu Komponen wajib menyebut komponen dan estimasi kedatangan.');
        }
        if ($status === 'Terkendala' && empty($input['note'])) {
            throw new InvalidArgumentException('Terkendala wajib menyebut alasannya.');
        }
        $work->update([
            'status' => $status,
            'progress' => $status === 'Selesai' ? 100 : max(0, min(100, (int) ($input['progress'] ?? 0))),
            'note' => $input['note'] ?? null, 'component' => $input['component'] ?? null,
            'component_eta' => $input['component_eta'] ?? null,
        ]);
        $order = $work->order;
        $all = $order->workOrders()->get();
        if ($all->count() === 2 && $all->every(fn ($w) => $w->status === 'Selesai')) {
            $order->update(['status' => 'QC']);
            self::notify('manajemen', "{$order->code} masuk QC, Firmware dan Produksi selesai.");
        } elseif ($order->status === 'Terbagi ke Teknis') {
            $order->update(['status' => 'Dalam Produksi']);
        }
        self::audit($user, 'work_order.update', "{$work->division} {$status}");
    }

    public static function recordQc(User $user, Order $order, array $input): void
    {
        $all = $order->workOrders()->get();
        // QC gabungan menjaga unit tidak lolos sebelum dua divisi selesai.
        if ($all->count() !== 2 || ! $all->every(fn ($w) => $w->status === 'Selesai')) {
            throw new InvalidArgumentException('QC terkunci sampai Firmware dan Produksi sama-sama selesai.');
        }
        if (! in_array($input['result'], ['Lulus','Gagal'], true)) {
            throw new InvalidArgumentException('Hasil QC harus Lulus atau Gagal.');
        }
        if ($input['result'] === 'Gagal' && ! in_array($input['target_division'] ?? '', ['firmware','produksi'], true)) {
            throw new InvalidArgumentException('QC gagal wajib menyebut divisi tujuan perbaikan.');
        }
        $order->qcRecords()->create([
            'result' => $input['result'], 'target_division' => $input['target_division'] ?? null,
            'note' => $input['note'] ?? null, 'created_by' => $user->id,
        ]);
        if ($input['result'] === 'Lulus') {
            $order->update(['status' => 'Siap Kirim']);
            self::notify('pengiriman', "{$order->code} lulus QC dan siap kirim.");
        } else {
            $order->workOrders()->where('division', $input['target_division'])
                ->update(['status' => 'Berjalan', 'progress' => 90]);
            $order->update(['status' => 'Dalam Produksi']);
            self::notify($input['target_division'], "{$order->code} gagal QC.");
        }
        self::audit($user, 'qc.record', "{$order->code} {$input['result']}");
    }

    public static function createShipment(User $user, Order $order, array $input): void
    {
        if (! in_array($order->status, ['Siap Kirim','Dalam Pengiriman'], true)) {
            throw new InvalidArgumentException('Pengiriman hanya untuk order yang sudah Siap Kirim.');
        }
        $order->shipments()->create($input);
        $order->update(['status' => ($input['status'] ?? '') === 'Selesai' ? 'Selesai' : 'Dalam Pengiriman']);
        self::audit($user, 'shipment.create', $order->code);
    }

    // Estimasi dihitung service Rust. Bila service mati, angka lokal dipakai
    // dan dilabeli apa adanya supaya Sales tidak mengira ini hasil service.
    public static function estimateRush(Order $order): array
    {
        $rows = $order->workOrders()->get();
        if ($rows->isEmpty()) {
            throw new InvalidArgumentException('Order belum terbagi ke Firmware dan Produksi.');
        }
        $payload = ['divisions' => $rows->map(fn ($w) => [
            'division' => $w->division, 'status' => $w->status, 'progress' => $w->progress,
            'updated_at_unix' => $w->updated_at->timestamp,
        ])->all()];
        try {
            $response = Http::timeout(2)->post(config('services.rush_estimator.url').'/estimate', $payload);
            if ($response->successful()) {
                return $response->json() + ['source' => 'rust-service'];
            }
        } catch (\Throwable) {
            // Jatuh ke estimasi lokal di bawah.
        }
        $slowest = $rows->sortBy('progress')->first();
        $remaining = 100 - $slowest->progress;
        $stale = $rows->contains(fn ($w) => $w->updated_at->lt(now()->subDay()));
        return [
            'bottleneck' => $slowest->division, 'bottleneck_status' => $slowest->status,
            'estimated_days' => $remaining === 0 ? 0 : max(1, (int) ceil($remaining / 25)),
            'stale_data' => $stale, 'source' => 'fallback-lokal',
            'note' => $stale ? 'Estimasi dari data lama, minta update progres sebelum dipakai ke klien.'
                             : 'Service Rust tidak terjangkau, ini estimasi lokal.',
        ];
    }

    public static function createRush(User $user, Order $order, array $input): RushRequest
    {
        $rush = $order->rushRequests()->create([
            'reason' => $input['reason'], 'requested_date' => $input['requested_date'] ?? null,
            'estimate' => self::estimateRush($order),
        ]);
        foreach (['firmware','produksi','atasan_sales','kepala_teknis'] as $role) {
            self::notify($role, "Permintaan percepatan {$order->code}: {$input['reason']}");
        }
        self::audit($user, 'rush.create', $order->code);
        return $rush;
    }

    public static function approveRush(User $user, RushRequest $rush): void
    {
        // Prioritas hanya bergerak bila dua persetujuan lengkap.
        if ($user->role === 'atasan_sales') $rush->sales_lead_approved = true;
        elseif ($user->role === 'kepala_teknis') $rush->tech_lead_approved = true;
        else throw new InvalidArgumentException('Persetujuan percepatan hanya dari atasan Sales dan kepala divisi teknis.');
        $rush->status = ($rush->sales_lead_approved && $rush->tech_lead_approved)
            ? 'Disetujui' : 'Menunggu Persetujuan';
        $rush->save();
        self::audit($user, 'rush.approve', $rush->order->code);
    }
}
