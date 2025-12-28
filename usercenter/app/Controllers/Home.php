<?php

namespace App\Controllers;

class Home extends BaseController
{
    /**
     * 首页
     */
    public function index(): string
    {

        return view('welcome_center');
    }
}
