<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        $supported = ['en', 'am'];
        $locale = in_array($locale, $supported) ? $locale : 'en';

        session(['locale' => $locale]);

        // Save to user profile if logged in
        if (auth()->check()) {
            auth()->user()->update(['preferred_language' => $locale]);
        }

        return back()->withHeaders(['Vary' => 'Accept-Language']);
    }
}
