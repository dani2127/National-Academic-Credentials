<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = session('locale')
            ?? auth()->user()?->preferred_language
            ?? config('app.locale', 'en');

        app()->setLocale(in_array($locale, ['en', 'am']) ? $locale : 'en');

        return $next($request);
    }
}
