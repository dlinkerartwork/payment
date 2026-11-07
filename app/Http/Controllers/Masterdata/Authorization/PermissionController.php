<?php

namespace App\Http\Controllers\Masterdata\Authorization;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;


class PermissionController extends Controller
{
  public function permission()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => "Home"], ["link" => "#", "name" => "Authorization"], ["name" => "Permission"]
    ];

    $permissions = Permission::all();
    return view('pages.masterdata.authorization.permission', compact('pageConfigs', 'breadcrumbs', 'permissions'));
  }

  public function permission_post(Request $request)
  {
    $permission = Permission::create(['name' => $request->name]);
    return redirect(route('permission.index'))->with('success','Permission has been created!');
  }

  public function permission_delete(Request $request)
  {
    $permission = Permission::find($request->id);
    $permission->delete();
    return redirect(route('permission.index'))->with('success', 'Permission has been deleted!');
  }

  public function permission_update(Request $request, $id)
  {
    $permission = Permission::find($id);
    $permission->name = $request->name;
    $permission->save();
    return redirect(route('permission.index'))->with('success', 'Permission has been edited!');
  }

  public function permission_enable(Request $request)
  {
    $permission = Permission::find($request->id);
    $permission->status = $request->status;
    $permission->save();
    return redirect(route('permission.index'))->with('success', 'Permission has been enabled!');
  }
	
  public function permission_disable(Request $request)
  {
    $permission = Permission::find($request->id);
    $permission->status = $request->status;
    $permission->save();
    return redirect(route('permission.index'))->with('success', 'Permission has been disabled!');
  }

}
