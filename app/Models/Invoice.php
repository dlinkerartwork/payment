<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
  protected $table = "invoice";

  public function layanan()
  {
    return $this->belongsTo('App\Models\Layanan');
  }

  public function customer()
  {
    return $this->belongsTo('App\Models\Customer');
  }

  public function langganan()
  {
    return $this->belongsTo('App\Models\Langganan');
  }

  public function user()
  {
    return $this->belongsTo('App\Models\User');
  }
}
