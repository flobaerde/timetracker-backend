<?php

namespace App\Controllers;

use App\Models\Location;

class LocationController extends Controller
{
    public function index(): void
    {
        $locations = Location::all();
        $this->jsonResponse($locations);
    }
}
