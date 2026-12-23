<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\SkillRequest;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SkillController
{
    public function index(?Skill $skill = null): View
    {
        $skills = Skill::orderBy('archived')->orderBy('position')->orderBy('id')->get();

        return view('admin.skills', ['skills' => $skills, 'editing' => $skill]);
    }

    public function store(SkillRequest $request): RedirectResponse
    {
        return $this->save($request, new Skill);
    }

    public function update(SkillRequest $request, Skill $skill): RedirectResponse
    {
        return $this->save($request, $skill);
    }

    private function save(SkillRequest $request, Skill $skill): RedirectResponse
    {
        $skill->fill($request->safe()->only(['name', 'position', 'visible']));
        if ($icon = $request->file('icon')) {
            $path = $icon->store('skills', 'local');
            if (! $path) {
                return back()->withInput()->withErrors(['icon' => 'Ikon gagal disimpan.']);
            }
            $skill->icon = $path;
        }
        $skill->save();

        return to_route('admin.skills')->with('success', 'Keahlian disimpan.');
    }

    public function archive(Skill $skill): RedirectResponse
    {
        $skill->archived = true;
        $skill->save();

        return to_route('admin.skills')->with('success', 'Keahlian diarsipkan.');
    }

    public function restore(Skill $skill): RedirectResponse
    {
        $skill->archived = false;
        $skill->save();

        return to_route('admin.skills')->with('success', 'Keahlian dipulihkan.');
    }
}
