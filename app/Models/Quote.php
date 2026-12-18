<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Quote extends Model {
    protected $guarded=[];
    protected $casts=['commercial'=>'array'];
    public function order() { return $this->belongsTo(Order::class); }
}
