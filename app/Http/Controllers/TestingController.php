<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\RouterosAPI;
use App\Client;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use App\Helpers\Helper;
use App\Query;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

class TestingController extends Controller
{
    public function index() {
    // Initiate client with config object
    $client = new Client([
      'host' => config('services.mikrotik.host'),
      'user' => config('services.mikrotik.user'),
      'pass' => config('services.mikrotik.pass'),
    ]);    

    // Create "where" Query object for RouterOS
    $query =
      (new Query('/ip/firewall/address-list/print'));

    // Send query and read response from RouterOS
    $response = $client->query($query)->read();

    return dd ( $response);
  }
}
