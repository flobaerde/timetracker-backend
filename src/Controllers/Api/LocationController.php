<?php

namespace App\Controllers\Api;

use App\Controllers\Controller;

use App\Models\Location;

class LocationController extends Controller
{
    public function index(): void
    {
        $locations = Location::all();
        $this->jsonResponse($locations);
    }
}
