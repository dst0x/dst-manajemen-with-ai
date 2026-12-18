<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('client'); $t->string('site')->nullable();
            $t->string('family')->nullable(); $t->date('target_date')->nullable(); $t->json('spec')->nullable();
            $t->string('status')->default('Menunggu Konfirmasi'); $t->foreignId('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('quotes', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version'); $t->string('status')->default('Draft');
            $t->json('commercial')->nullable(); $t->foreignId('created_by')->nullable(); $t->timestamps();
        });
        Schema::create('work_orders', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('division'); $t->string('status')->default('Belum Dimulai');
            $t->unsignedTinyInteger('progress')->default(0); $t->text('note')->nullable();
            $t->string('component')->nullable(); $t->date('component_eta')->nullable(); $t->timestamps();
            $t->unique(['order_id','division']);
        });
        Schema::create('qc_records', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('result'); $t->string('target_division')->nullable(); $t->text('note')->nullable();
            $t->foreignId('created_by')->nullable(); $t->timestamps();
        });
        Schema::create('shipments', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->date('schedule')->nullable(); $t->text('document_note')->nullable();
            $t->string('handover')->nullable(); $t->date('warranty_until')->nullable();
            $t->string('status')->default('Dalam Pengiriman'); $t->timestamps();
        });
        Schema::create('rush_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->text('reason'); $t->date('requested_date')->nullable(); $t->json('estimate')->nullable();
            $t->boolean('sales_lead_approved')->default(false); $t->boolean('tech_lead_approved')->default(false);
            $t->string('status')->default('Menunggu Persetujuan'); $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id(); $t->string('actor'); $t->string('action'); $t->text('detail')->nullable(); $t->timestamps();
        });
        Schema::create('division_notifications', function (Blueprint $t) {
            $t->id(); $t->string('role'); $t->text('message'); $t->timestamps();
        });
        Schema::create('sensors', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('category'); $t->string('sku')->nullable();
            $t->string('note')->nullable(); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['sensors','division_notifications','audit_logs','rush_requests','shipments','qc_records','work_orders','quotes','orders'] as $table) Schema::dropIfExists($table);
    }
};
