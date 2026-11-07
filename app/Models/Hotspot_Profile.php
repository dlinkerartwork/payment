<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hotspot_Profile extends Model
{
  protected $table = "hotspot_profile";

  public function customer()
  {
    return $this->hasMany('App\Models\Customer');
  }

  public function layanan()
  {
    return $this->belongsTo('App\Models\Layanan');
  }
}

