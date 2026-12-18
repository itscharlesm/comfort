<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class MainController extends Controller
{
    public function login()
    {
        return view('login');
    }
}