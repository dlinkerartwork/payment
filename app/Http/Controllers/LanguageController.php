<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;

class LanguageController extends Controller
{
    public function swap($locale): RedirectResponse
    {
        $allowed = ['id', 'en'];
        if (!in_array($locale, $allowed, true)) {
            abort(404);
        }

        session(['locale' => $locale]);
        App::setLocale($locale);

        return redirect()->back();
    }
}
