<?php

namespace App\Http\Controllers;
use App\Helpers\Helper;

class DashboardController extends Controller
{
    public function index()
    {
      $pageConfigs = Helper::getPageConfigs();
      $breadcrumbs = [
        ["link" => "/", "name" => __('locale.Home')], ["name" => "Dashboard"]
      ];
        return view('/pages/dashboard-modern', compact('pageConfigs', 'breadcrumbs'));
    }

}
