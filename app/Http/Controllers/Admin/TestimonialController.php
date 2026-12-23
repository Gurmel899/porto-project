<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TestimonialController
{
    public function index(): View
    {
        $testimonials = Testimonial::orderBy('archived')->ordered()->simplePaginate(15, ['id', 'name', 'company', 'rating', 'review', 'position', 'featured', 'published', 'archived']);

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function create(): View
    {
        return $this->edit(new Testimonial);
    }

    public function edit(Testimonial $testimonial): View
    {
        abort_if($testimonial->archived, 404);

        return view('admin.testimonials.form', ['testimonial' => $testimonial]);
    }

    public function store(TestimonialRequest $request): RedirectResponse
    {
        return $this->update($request, new Testimonial);
    }

    public function update(TestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        abort_if($testimonial->archived, 409);
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('testimonials', 'local');
            abort_unless($path, 500, 'Foto gagal disimpan.');
            $testimonial->photo_path = $path;
        }
        $testimonial->fill($request->safe()->except('photo'))->save();

        return to_route('admin.testimonials.index')->with('success', 'Testimoni berhasil disimpan.');
    }

    public function archive(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->archived = true;
        $testimonial->published = false;
        $testimonial->save();

        return to_route('admin.testimonials.index')->with('success', 'Testimoni diarsipkan.');
    }

    public function restore(Testimonial $testimonial): RedirectResponse
    {
        abort_unless($testimonial->archived, 409);
        $testimonial->archived = false;
        $testimonial->published = false;
        $testimonial->save();

        return to_route('admin.testimonials.index')->with('success', 'Testimoni dipulihkan sebagai draf.');
    }
}
