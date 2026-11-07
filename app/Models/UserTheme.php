<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTheme extends Model
{
  protected $table="user_theme";

  protected $fillable=['user_id'];

  public function user()
  {
    return $this->belongsTo('App\Models\User');
  }
}
