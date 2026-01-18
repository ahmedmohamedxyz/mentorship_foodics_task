<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\TransactionController;

Route::post('/webhooks/{bank}', [WebhookController::class, 'handle'])
    ->whereIn('bank', ['foodics', 'acme']);

Route::get('/transactions/xml', [TransactionController::class, 'listXml']);

