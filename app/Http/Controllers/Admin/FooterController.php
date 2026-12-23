<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\FooterRequest;
use App\Models\PortfolioProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FooterController
{
    public function edit(): View
    {
        $profile = PortfolioProfile::current();

        return view('admin.footer', ['profile' => $profile, 'footer' => $profile->footerSettings()]);
    }

    public function update(FooterRequest $request): RedirectResponse
    {
        $profile = PortfolioProfile::current();
        $data = $request->validated();
        $data['socials'] = collect($data['socials'])->sortBy('position', SORT_NUMERIC)->values()->all();
        $profile->footer = $data;
        $profile->save();

        return to_route('admin.footer')->with('success', 'Footer dan media sosial berhasil diperbarui.');
    }
}
