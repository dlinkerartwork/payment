<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Setting;
use Session;

class LockInputMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
      if (Setting::where('key', 'lock_input')->first()->value==1) {
            Session::flash('warning', 'Input terkunci, pembayaran akan masuk ke bulan berikutnya!'); 
            return $next($request);
      }
      return $next($request);


    }
}
