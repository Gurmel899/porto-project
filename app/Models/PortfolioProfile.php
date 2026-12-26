<?php

namespace App\Models;

use App\Services\MediaFile;
use Illuminate\Database\Eloquent\Model;

class PortfolioProfile extends Model
{
    protected $fillable = ['name', 'bio', 'roles'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'contact' => 'array', 'footer' => 'array', 'seo' => 'array'];
    }

    public function websiteSettings(): array
    {
        return array_filter($this->seo ?? [], fn ($value) => $value !== null) + [
            'site_name' => $this->name,
            'brand' => 'GS',
            'title' => 'Portofolio | '.($this->roles[0] ?? 'Full-stack Developer'),
            'description' => str($this->bio)->squish()->limit(160)->toString(),
            'favicon' => null,
            'cover' => null,
        ];
    }

    public function footerSettings(): array
    {
        $settings = ($this->footer ?? []) + [
            'description' => config('footer.description'),
            'copyright' => 'Hak cipta dilindungi.',
            'show_cv' => true,
            'socials' => config('footer.socials'),
        ];
        $settings['name'] = $settings['name'] ?? $this->name;

        return $settings;
    }

    public function publicContact(): array
    {
        return ($this->contact ?? []) + [
            'heading' => 'Mari bekerja sama',
            'intro' => 'Punya ide proyek atau ingin berdiskusi? Ceritakan kebutuhan Anda lewat formulir ini.',
        ];
    }

    public static function current(): self
    {
        $profile = self::find(1);
        if ($profile) {
            return $profile;
        }

        $profile = new self([
            'name' => config('footer.name'),
            'bio' => 'Saya membangun aplikasi web dengan Laravel. Saya senang mengerjakan kedua sisinya, dari merancang struktur data hingga merapikan pengalaman orang yang memakainya.',
            'roles' => ['Full-stack Developer', 'Laravel Developer', 'Web Developer'],
        ]);
        $profile->id = 1;

        return $profile;
    }

    public function cvFile(): ?string
    {
        if ($this->cv_path) {
            $media = $this->cv_path === 'portfolio/cv.pdf'
                ? MediaFile::local($this->cv_path, 'portfolio', ['application/pdf'])
                : MediaFile::local($this->cv_path, 'portfolio/cv', ['application/pdf']);

            return $media['path'] ?? null;
        }

        $media = MediaFile::local('portfolio/cv.pdf', 'portfolio', ['application/pdf'])
            ?? MediaFile::bundled('cv.pdf', ['application/pdf']);

        return $media['path'] ?? null;
    }

    public function portraitUrl(): ?string
    {
        if (MediaFile::local($this->photo_path, 'portfolio/photo', MediaFile::IMAGE_TYPES)) {
            return route('profile.photo', ['v' => $this->updated_at->timestamp]);
        }

        return MediaFile::bundled('profile.webp', ['image/webp']) ? asset('profile.webp') : null;
    }
}
