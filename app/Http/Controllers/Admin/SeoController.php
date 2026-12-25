<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SeoRequest;
use App\Models\PortfolioProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeoController
{
    public function edit(): View
    {
        $profile = PortfolioProfile::current();

        return view('admin.seo', ['settings' => $profile->seo ?? [], 'defaults' => $profile->websiteSettings()]);
    }

    public function update(SeoRequest $request): RedirectResponse
    {
        $profile = PortfolioProfile::current();
        $settings = $request->safe()->except(['favicon', 'cover']) + ($profile->seo ?? []);
        foreach (['favicon', 'cover'] as $key) {
            if ($request->hasFile($key)) {
                $path = $request->file($key)->store('seo', 'local');
                abort_unless($path, 500, 'Gambar gagal disimpan.');
                $settings[$key] = $path;
            }
        }
        $profile->seo = $settings;
        $profile->save();

        return to_route('admin.seo')->with('success', 'Pengaturan SEO dan website berhasil disimpan.');
    }
}
