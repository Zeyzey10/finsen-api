<?php

namespace App\Http\Controllers;

use App\Models\Client;

abstract class Controller
{
    /** Client connecté (les routes client sont protégées par le middleware "client"). */
    protected function client(): Client
    {
        return auth()->user()->client;
    }
}
