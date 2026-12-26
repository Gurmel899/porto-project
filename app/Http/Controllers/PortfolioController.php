<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Certificate;
use App\Models\ContactMessage;
use App\Models\PortfolioProfile;
use App\Models\Project;
use App\Models\Service;
use App\Models\Skill;
use App\Models\Testimonial;
use App\Models\TimelineEntry;
use App\Services\AdminTwoFactor;
use App\Services\AnalyticsRecorder;
use App\Services\MediaFile;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortfolioController extends Controller
{
    public function index(): View
    {
        $profile = PortfolioProfile::current();
        $projects = Project::published()->with(['skills' => fn ($query) => $query->where('visible', true)->where('archived', false)->select(['skills.id', 'name', 'icon'])])
            ->orderByDesc('featured')->orderBy('position')->orderBy('id')->get()->all();

        return view('portfolio.index', [
            'profile' => $profile,
            'seo' => $profile->websiteSettings(),
            'timeline' => TimelineEntry::where('published', true)->where('archived', false)
                ->orderByDesc('kind')->ordered()->get()->groupBy('kind'),
            'contact' => $profile->publicContact(),
            'hasCv' => $profile->cvFile() !== null,
            'portraitUrl' => $profile->portraitUrl(),
            'roles' => $profile->roles,
            'projects' => $projects,
            'categories' => array_unique(array_column($projects, 'category')),
            'testimonials' => Testimonial::where('published', true)->where('archived', false)->ordered()
                ->get(['id', 'name', 'company', 'photo_path', 'review', 'rating']),
            'services' => Service::where('published', true)->where('archived', false)->ordered()
                ->get(['title', 'icon', 'description', 'scope', 'price', 'duration', 'featured']),
            'skills' => Skill::where('visible', true)->where('archived', false)->orderBy('position')->orderBy('id')->get(['id', 'name', 'icon']),
            'certificates' => Certificate::published()->orderBy('position')->latest('issued_on')->latest('id')->get(['id', 'title', 'category', 'issuer', 'issued_on', 'expires_on', 'credential', 'verification_url', 'extension']),
            'footer' => $profile->footerSettings(),
        ]);
    }

    public function skillIcon(Skill $skill): BinaryFileResponse
    {
        abort_unless(($skill->visible && ! $skill->archived) || app(AdminTwoFactor::class)->canPreview(request()), 404);
        $media = MediaFile::local($skill->icon, 'skills', MediaFile::IMAGE_TYPES);
        abort_if($media === null, 404);

        return response()->file($media['path'], ['Content-Type' => $media['mime'], 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function testimonialPhoto(Testimonial $testimonial): BinaryFileResponse
    {
        abort_unless($testimonial->published && ! $testimonial->archived, 404);
        $media = MediaFile::local($testimonial->photo_path, 'testimonials', MediaFile::IMAGE_TYPES);
        abort_if($media === null, 404);

        return response()->file($media['path'], ['Content-Type' => $media['mime'], 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function photo(): BinaryFileResponse
    {
        $media = MediaFile::local(PortfolioProfile::current()->photo_path, 'portfolio/photo', MediaFile::IMAGE_TYPES);
        abort_if($media === null, 404);

        return response()->file($media['path'], ['Content-Type' => $media['mime'], 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $target = route('portfolio.index').'#contact';

        try {
            ContactMessage::create($request->validated());
        } catch (QueryException $exception) {
            // SQL errors can contain private contact data and bound values.
            Log::error('Penyimpanan pesan kontak gagal.', ['exception_type' => $exception::class]);

            return redirect($target)->withInput()->with('contact_error', 'Pesan belum tersimpan. Silakan coba lagi.');
        }

        app(AnalyticsRecorder::class)->record($request, 'contact');

        return redirect($target)->with('contact_success', 'Terima kasih, pesan Anda sudah tersimpan.');
    }
}
