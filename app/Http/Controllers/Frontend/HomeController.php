<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;

class HomeController extends Controller
{
    public function index()
    {
        // Static for now, will come from the products table once the menu is built
        $data['cuts'] = [
            ['name' => 'Whole Chicken', 'note' => 'Cleaned and ready to cook', 'tag' => 'Best seller', 'tone' => 'ember'],
            ['name' => 'Boneless Breast', 'note' => 'Lean cuts for grills and wraps', 'tag' => 'High protein', 'tone' => 'navy'],
            ['name' => 'Karahi Cut', 'note' => 'Small pieces, perfect for karahi', 'tag' => 'Family favourite', 'tone' => 'comb'],
            ['name' => 'Drumsticks', 'note' => 'Juicy legs for roasting and BBQ', 'tag' => 'BBQ ready', 'tone' => 'navy'],
            ['name' => 'Wings', 'note' => 'Crispy, saucy, made for sharing', 'tag' => 'Snack time', 'tone' => 'ember'],
            ['name' => 'Chicken Qeema', 'note' => 'Freshly minced on order', 'tag' => 'Minced daily', 'tone' => 'comb'],
        ];

        return view('frontend.home', $data);
    }
}
