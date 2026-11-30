<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class VerifyController extends Controller
{
    private function checkSso()
    {
        $verify = verifySsoToken();
        if (!$verify['success']) {
            return redirect($verify['redirect']);
        }

        return null;
    }    

    public function index(Request $request)
    {
        if ($redirect = $this->checkSso()) {
            return $redirect;
        }
        
        return view('dashboard.dashboard');
    }
}
