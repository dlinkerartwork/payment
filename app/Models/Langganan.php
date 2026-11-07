<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Langganan extends Model
{
  protected $table = "langganan";

  public function invoice()
  {
    return $this->hasMany('App\Models\Invoice');
  }
  public function customer()
  {
    return $this->belongsTo('App\Models\Customer');
  }

  public function layanan()
  {
    return $this->belongsTo('App\Models\Layanan');
  }

}
