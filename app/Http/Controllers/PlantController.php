<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PlantController extends Controller
{
    public function select(Request $request)
    {
        $data = $request->validate(['plant' => 'required|in:stamping,engine']);
        $request->session()->put('plant', $data['plant']);
        return redirect()->route('home', ['plant' => $data['plant']]);
    }
}
