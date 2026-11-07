<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
  protected $table = "customer";

  public function invoice()
  {
    return $this->hasMany('App\Models\Invoice');
  }

  public function getNoIdentitasAttribute($value)
  {
      if ($value) {
        return "*****".substr($value, -6);
      }else {
        return "-";
      }
  }

  public function langganan()
  {
    return $this->hasMany('App\Models\Langganan');
  }
  
  
}
 