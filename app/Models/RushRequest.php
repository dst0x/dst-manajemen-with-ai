<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RushRequest extends Model {
    protected $guarded=[];
    protected $casts=['estimate'=>'array','requested_date'=>'date','sales_lead_approved'=>'boolean','tech_lead_approved'=>'boolean'];
    public function order() { return $this->belongsTo(Order::class); }
}
