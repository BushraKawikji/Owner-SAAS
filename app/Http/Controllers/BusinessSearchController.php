<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessSearchController extends Controller
{
    public function show(): View
    {
        return view('business-search');
    }

    public function store(Request $request)
    {
        // TODO: Implement the logic to store the business in the database
    }
}
