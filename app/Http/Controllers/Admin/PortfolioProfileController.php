<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\PortfolioProfileRequest;
use App\Models\PortfolioProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class PortfolioProfileController
{
    public function edit(): View
    {
        return view('admin.profile', ['profile' => PortfolioProfile::current()]);
    }

    public function update(PortfolioProfileRequest $request): RedirectResponse
    {
        $profile = PortfolioProfile::current();
        $profile->fill($request->safe()->only(['name', 'bio', 'roles']));
        foreach (['photo', 'cv'] as $field) {
            if ($file = $request->file($field)) {
                $profile->{$field.'_path'} = $file->store('portfolio/'.$field, 'local') ?: throw new RuntimeException('Unggahan gagal disimpan.');
            }
        }
        $profile->save();

        return to_route('admin.profile')->with('success', 'Profil berhasil diperbarui.');
    }
}
