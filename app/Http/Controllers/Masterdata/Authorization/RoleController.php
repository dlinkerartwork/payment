<?php

namespace App\Http\Controllers\Masterdata\Authorization;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;

class RoleController extends Controller
{
  public function index()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["link" => "#", "name" => __('locale.Authorization')], ["name" => "Role"]
    ];

    $role = Role::all();
    return view('pages.masterdata.authorization.role', compact('pageConfigs', 'breadcrumbs', 'role'));
  }

  public function add_role()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["link" => "#", "name" => __('locale.Authorization')], ["link" => route('role.index'), "name" => "Role"], ["name" => "Tambah"]
    ];

    $permissions = Permission::all();
    return view('pages.masterdata.authorization.add_role', compact('pageConfigs', 'breadcrumbs','permissions'));
  }

  public function post(Request $request)
  {

    $role = new Role;
    $role->name = $request->name;
    $role->save();
    $role->syncPermissions($request->permission);
    return redirect(route('role.index'))->with('success', 'Role has been created!');
  }

  public function edit_role($id)
  {
    if ($id == 1) {
      return redirect(route('role.index'));
    }
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["link" => "#", "name" => __('locale.Authorization')], ["link" => route('role.index'), "name" => "Role"], ["name" => "Edit"]
    ];

    $role = Role::find($id);
    $permissions = Permission::all();
    return view('pages.masterdata.authorization.edit_role', compact('pageConfigs', 'breadcrumbs', 'role','permissions'));
  }

  public function update_role(Request $request,$id)
  {
    if ($id == 1) {
      return redirect(route('role.index'));
    }
    $role = Role::find($id);
    $role->name = $request->name;
    $role->save();
    $role->syncPermissions($request->permission);
    return redirect(route('role.index'))->with('success', 'Role Permission has been saved!');
  }

  public function delete_role(Request $request)
  {
    if ($request->id==1) {
      return redirect(route('role.index'));
    }
    $role = Role::find($request->id);
    $role->delete();
    return redirect(route('role.index'))->with('success', 'Role has been deleted!');
  }
}
