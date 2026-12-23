<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\PublicContactRequest;
use App\Models\PortfolioProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicContactController
{
    public function edit(): View
    {
        return view('admin.public-contact', ['contact' => PortfolioProfile::current()->publicContact()]);
    }

    public function update(PublicContactRequest $request): RedirectResponse
    {
        $profile = PortfolioProfile::current();
        $profile->contact = $request->validated();
        $profile->save();

        return to_route('admin.public-contact')->with('success', 'Kontak publik berhasil diperbarui.');
    }
}
