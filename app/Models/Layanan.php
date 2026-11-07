<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
  protected $table = "layanan";

  public function langganan()
  {
    return $this->belongsTo('App\Models\Langganan');
  }


}
