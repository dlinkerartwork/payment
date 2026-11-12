<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    
    'mikrotik' => [
      // Opt-out for isolated local payment tests; enabled by default everywhere.
      'write_enabled' => env('MIKROTIK_WRITE_ENABLED', true),
      'host' => env('host'),
      'user' => env('user'),
      'pass' => env('pass'),
    ],
    
    'pppoemikrotik' => [
	'pppoehost' => env('pppoehost'),
	'pppoeuser' => env('pppoeuser'),
	'pppoepass' => env('pppoepass'),
    ],

    'hotspotm' => [
	'hotspotmhost' => env('hotspotmhost'),
	'hotspotmuser' => env('hotspotmuser'),
	'hotspotmpass' => env('hotspotmpass'),
    ],

    'hotspot' => [
	'hotspothost' => env('hotspothost'),
	'hotspotuser' => env('hotspotuser'),
	'hotspotpass' => env('hotspotpass'),
    ],
    
    'hotspotbinding' => [
	'bindinghost' => env('bindinghost'),
	'bindinguser' => env('bindinguser'),
	'bindingpass' => env('bindingpass'),
    ],

];
