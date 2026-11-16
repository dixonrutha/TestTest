<?php
/*
|--------------------------------------------------------------------------
| Paste these into your existing CodeIgniter 4 config files
|--------------------------------------------------------------------------
*/

// ---------- app/Config/Filters.php ----------
// inside public array $aliases = [ ... ]:
//
//     'apikey' => \App\Filters\ApiKeyFilter::class,

// ---------- app/Config/Routes.php ----------
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api', 'filter' => 'apikey'], static function ($routes) {
    $routes->post('sms/send', 'SmsController::send');
});

// ---------- CSRF ----------
// If CSRF is enabled globally in app/Config/Filters.php, exclude the API:
//
//     'csrf' => ['except' => ['api/*']],
