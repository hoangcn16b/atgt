<?php

namespace App\Http\Controllers;

use App\Support\GameFlow;
use App\Support\Network;

/**
 * Màn hình trình chiếu (mở trên laptop nối máy chiếu, bấm F11 để toàn màn hình).
 */
class ScreenController extends Controller
{
    public function index()
    {
        return view('screen', ['playUrl' => Network::playUrl()]);
    }

    public function state()
    {
        return GameFlow::payload('screen');
    }
}
