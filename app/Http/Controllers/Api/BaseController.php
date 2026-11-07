<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class BaseController extends Controller
{
  public function responseSuccess($result, $code =200, $message = 'Success')
  {
    $response = [
        'status'  =>  $code,
        'data'  =>  $result,
        'message' => $message,
    ];

    return response()->json($response,$code);
  }

  public function responseError($error, $code =422, $errorDetails =[])
  {
    $response = [
        'status'  =>  $code,
        'message'  =>  $error
    ];

    if (!empty($errorDetails)) {
      $response['error'] = $errorDetails;
    }

    return response()->json($response,$code);
  }
}
