<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController
{
    public function index(): View
    {
        $services = Service::orderBy('archived')->ordered()->simplePaginate(15, ['id', 'title', 'icon', 'description', 'position', 'featured', 'published', 'archived']);

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        return $this->edit(new Service);
    }

    public function edit(Service $service): View
    {
        abort_if($service->archived, 404);

        return view('admin.services.form', ['service' => $service, 'icons' => Service::ICONS]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        return $this->update($request, new Service);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        abort_if($service->archived, 409);
        $service->fill($request->validated())->save();

        return to_route('admin.services.index')->with('success', 'Layanan berhasil disimpan.');
    }

    public function archive(Service $service): RedirectResponse
    {
        $service->archived = true;
        $service->published = false;
        $service->save();

        return to_route('admin.services.index')->with('success', 'Layanan diarsipkan.');
    }

    public function restore(Service $service): RedirectResponse
    {
        abort_unless($service->archived, 409);
        $service->archived = false;
        $service->published = false;
        $service->save();

        return to_route('admin.services.index')->with('success', 'Layanan dipulihkan sebagai draf.');
    }
}
