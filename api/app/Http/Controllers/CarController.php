<?php

namespace App\Http\Controllers;

use App\Models\Car;

class CarController extends Controller
{
    public function index()
    {
        return Car::with('options')->orderBy('id')->get();
    }
}
