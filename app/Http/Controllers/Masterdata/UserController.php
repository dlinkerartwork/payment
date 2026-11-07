<?php

namespace App\Http\Controllers\Masterdata;

use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserTheme;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Hash;
use Auth;

class UserController extends Controller
{
    public function index()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "User"]
      ];

      $user = User::all();

      return view('pages.masterdata.user.index', compact('pageConfigs', 'breadcrumbs', 'user'));
    }

    public function add()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["link" => route('user.index'), "name" => "User"], ["name" => "Tambah"]
      ];

      $role = Role::all();
      return view('pages.masterdata.user.tambah', compact('pageConfigs', 'breadcrumbs','role'));
    }

    function post(Request $request)
    {
      $user = new User;
      $user->name = $request->name;
      $user->username = $request->username;
      $user->email = $request->email;
      $user->password = Hash::make($request->password);
      $user->save();
      $user->syncRoles([$request->role]);
      $theme = UserTheme::firstOrCreate(['user_id'=>$user->id]);
      return redirect(route('user.index'))->with('success','User has been created!');
    }



    public function edit($id)
    {

      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["link" => route('user.index'), "name" => "User"], ["name" => "Edit"]
      ];

      $role = Role::all();
      $user = User::find($id);

      return view('pages.masterdata.user.edit', compact('pageConfigs', 'breadcrumbs','role','user'));
    }

    public function update(Request $request,$id)
    {
      $user = User::find($id);
      $user->name = $request->name;
      $user->username = $request->username;
      $user->email = $request->email;

      if ($request->password) {
        $user->password = Hash::make($request->password);
      }
      $user->save();
      $user->syncRoles([$request->role]);
      return redirect(route('user.index'))->with('success','User has been saved!');
    }

    public function delete(Request $request)
    {
      $user = User::find($request->id);
      $user->delete();
      return redirect(route('user.index'))->with('success', 'User has been deleted!');
    }

    public function block(Request $request)
    {
      $user = User::find($request->id);
      $user->status = 0;
      $user->save();
      return redirect(route('user.index'))->with('success', 'User has been blocked!');
    }

    public function active(Request $request)
    {
      $user = User::find($request->id);
      $user->status = 1;
      $user->save();
      return redirect(route('user.index'))->with('success', 'User has been activated!');
    }
}
