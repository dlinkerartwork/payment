<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Session;

class StatusMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
     public function handle($request, Closure $next, $guard = null)
     {
         $user = $request->user();
         if (Auth::guard($guard)->check()) {
           if (!$user->status) {
             Session::flush();
             return redirect(route('login'))->with('warning', 'You are not allowed to access the website, please contact Administrator! ');

           }
           return $next($request);
         }

         return redirect(route('login'))->with('warning', 'You are not allowed to access the website, please contact Administrator! ');

     }
}
