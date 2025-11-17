<?php
namespace App\Controllers;
use App\Utils\View;

class HomeController
{
    public function index()
    {
        return View::render('home/index');
    }
}