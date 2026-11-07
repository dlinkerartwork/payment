<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Auth;

class ProfileController extends Controller
{
  public function index()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Profile"]
    ];

    $user = Auth::user();

    return view('pages.profile', compact('pageConfigs', 'breadcrumbs', 'user'));
  }

  public function update(Request $request)
  {
    if (User::where('username', $request->username)->where('id','!=', Auth::id())->first()) {
      return redirect(route('profile.index'))->with('warning','Username sudah didaftarkan!');
    }

    if (User::where('email', $request->email)->where('id','!=', Auth::id())->first()) {
      return redirect(route('profile.index'))->with('warning','Email sudah didaftarkan!');
    }
    $user = User::find(Auth::id());
    $user->name = $request->name;
    $user->username = $request->username;
    $user->email = $request->email;
    if ($request->password) {
      $user->password = Hash::make($request->password);
    }
    $user->save();
    return redirect(route('profile.index'))->with('success','Profile berhasil disimpan!');
  }
}
