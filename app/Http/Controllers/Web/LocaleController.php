<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $supported = array_keys(config('app.supported_locales', ['en' => 'English']));

        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in($supported)],
        ]);

        $locale = $data['locale'];
        $request->session()->put('locale', $locale);

        if ($user = $request->user()) {
            $user->locale = $locale;
            $user->save();
        }

        app()->setLocale($locale);

        return back()->with('status', __('Language updated.'));
    }
}
