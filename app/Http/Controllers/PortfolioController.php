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
use App\Services\AnalyticsRecorder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
                ->orderByDesc('kind')->ordered()->get(['kind', 'title', 'organization', 'location', 'started_at', 'ended_at', 'description'])->groupBy('kind'),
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
        abort_unless(($skill->visible && ! $skill->archived) || auth()->user()?->can('access-admin'), 404);
        $disk = Storage::disk('local');
        abort_unless(str_starts_with($skill->icon ?? '', 'skills/') && $disk->exists($skill->icon), 404);

        return response()->file($disk->path($skill->icon), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function testimonialPhoto(Testimonial $testimonial): BinaryFileResponse
    {
        abort_unless($testimonial->published && ! $testimonial->archived, 404);
        $disk = Storage::disk('local');
        $path = $testimonial->photo_path;
        abort_unless($path && str_starts_with($path, 'testimonials/') && $disk->exists($path), 404);

        return response()->file($disk->path($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function photo(): BinaryFileResponse
    {
        $path = PortfolioProfile::current()->photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['X-Content-Type-Options' => 'nosniff']);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $target = route('portfolio.index').'#contact';

        try {
            ContactMessage::create($request->validated());
        } catch (QueryException $exception) {
            report($exception->getPrevious() ?? $exception);

            return redirect($target)->withInput()->with('contact_error', 'Pesan belum tersimpan. Silakan coba lagi.');
        }

        app(AnalyticsRecorder::class)->record($request, 'contact');

        return redirect($target)->with('contact_success', 'Terima kasih, pesan Anda sudah tersimpan.');
    }
}
