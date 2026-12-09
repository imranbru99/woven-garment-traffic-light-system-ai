<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PwaController extends Controller
{
    public function inline(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && ($user->can('inline.create') || $user->can('inline.view')), 403);

        return view('pwa.inline', [
            'user' => $user,
            'locale' => app()->getLocale(),
        ]);
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        $supported = config('tls.supported_locales', ['en', 'bn']);
        if (in_array($locale, $supported, true)) {
            $request->session()->put('locale', $locale);
            if ($request->user()) {
                $request->user()->update(['locale' => $locale]);
            }
        }

        return back();
    }
}
