<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    protected $guarded=[];
    protected $casts=['spec'=>'array','target_date'=>'date'];
    public function quotes() { return $this->hasMany(Quote::class); }
    public function workOrders() { return $this->hasMany(WorkOrder::class); }
    public function qcRecords() { return $this->hasMany(QcRecord::class); }
    public function shipments() { return $this->hasMany(Shipment::class); }
    public function rushRequests() { return $this->hasMany(RushRequest::class); }
}
