<?php

namespace App\Http\Controllers\Masterdata;

use App\Models\Layanan;
use App\Models\Langganan;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Mikromon;
use App\RouterosAPI;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LayananController extends Controller
{



  public function index()
  {
    $pageConfigs = Helper::getPageConfigs();
    $breadcrumbs = [
      ["link" => "/", "name" => __('locale.Home')], ["name" => "Layanan"]
    ];

    $layanan = Layanan::all();

    // $mikro = new Mikromon();
    // $hotspot = $mikro->pppoeImportData();
    // $num = 4;
    // $num_padded = sprintf("%05d", $num);
    // echo "update langganan l inner join customer c on c.id = l.customer_id 
    // set username='hardi', password='walet' where c.cust_id = '".$num_padded."'";
    // return dd($hotspot);

    
    
    return view('pages.masterdata.layanan.index', compact('pageConfigs', 'breadcrumbs', 'layanan'));
  }

  public function post(Request $request)
  {

    $layanan = new Layanan;
    $layanan->nama = $request->nama;
    $layanan->profile = $request->profile;
    $layanan->harga = $request->harga;
    $layanan->save();

    return redirect(route('layanan.index'))->with('success','Service has been created!');
  }

  public function update(Request $request,$id)
  {
    $layanan = Layanan::find($id);
    $layanan->nama = $request->nama;
    $layanan->profile = $request->profile;
    $layanan->harga = $request->harga;
    
    $layanan->save();

    return redirect(route('layanan.index'))->with('success','Service has been saved!');
  }

  public function delete(Request $request)
  {
    $layanan = Layanan::find($request->id);
    $layanan->delete();

    return redirect(route('layanan.index'))->with('success','Service has been deleted!');
  }
}
