<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;

class HomeController extends Controller
{
public function index()
{
$categories = Category::query()
    ->where('is_active', true)
    ->orderBy('name')
    ->get();
return view('home', compact('categories'));
}
}
