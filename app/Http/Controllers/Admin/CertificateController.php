<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CatalogFilterRequest;
use App\Http\Requests\Admin\CertificateRequest;
use App\Models\Certificate;
use App\Services\CatalogFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CertificateController
{
    public function index(CatalogFilterRequest $request, CatalogFilter $filter): View
    {
        $stats = DB::table('analytics_events')->where('event', 'certificate')->whereNotNull('certificate_id')
            ->selectRaw('certificate_id, count(*) as views, count(distinct visitor) as visitors')->groupBy('certificate_id');
        $filters = $request->filters();
        $query = Certificate::leftJoinSub($stats, 'stats', 'stats.certificate_id', '=', 'certificates.id')
            ->select(['certificates.id', 'title', 'issuer', 'category', 'issued_on', 'expires_on', 'published', 'archived', 'views', 'visitors']);
        $certificates = $filter->apply($query, $filters, ['certificates.title', 'certificates.issuer', 'certificates.category'])
            ->orderBy('archived')->orderBy('position')->latest('issued_on')->latest('certificates.id')->simplePaginate(15)->appends($filters);

        return view('admin.certificates.index', compact('certificates', 'filters'));
    }

    public function create(): View
    {
        return $this->edit(new Certificate);
    }

    public function edit(Certificate $certificate): View
    {
        abort_if($certificate->archived, 404);

        return view('admin.certificates.form', [
            'certificate' => $certificate,
            'categories' => Certificate::distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function store(CertificateRequest $request): RedirectResponse
    {
        return $this->update($request, new Certificate);
    }

    public function update(CertificateRequest $request, Certificate $certificate): RedirectResponse
    {
        abort_if($certificate->archived, 409);
        $certificate->fill($request->safe()->except('document'));
        if ($file = $request->file('document')) {
            $path = $file->store('certificates', 'local');
            if (! $path) {
                return back()->withInput()->withErrors(['document' => 'Berkas gagal disimpan.']);
            }
            $certificate->path = $path;
            $certificate->extension = $file->extension();
        }
        $certificate->save();

        return to_route('admin.certificates.index')->with('success', 'Sertifikat disimpan.');
    }

    public function archive(Certificate $certificate): RedirectResponse
    {
        $certificate->archived = true;
        $certificate->published = false;
        $certificate->save();

        return to_route('admin.certificates.index')->with('success', 'Sertifikat diarsipkan.');
    }

    public function restore(Certificate $certificate): RedirectResponse
    {
        abort_unless($certificate->archived, 409);
        $certificate->archived = false;
        $certificate->published = false;
        $certificate->save();

        return to_route('admin.certificates.index')->with('success', 'Sertifikat dipulihkan sebagai draf.');
    }
}
