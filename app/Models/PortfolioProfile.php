<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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
        $path = Storage::disk('local')->path($this->cv_path ?? 'portfolio/cv.pdf');
        if (is_file($path)) {
            return $path;
        }

        return ! $this->cv_path && is_file(public_path('cv.pdf')) ? public_path('cv.pdf') : null;
    }

    public function portraitUrl(): ?string
    {
        if ($this->photo_path && Storage::disk('local')->exists($this->photo_path)) {
            return route('profile.photo', ['v' => $this->updated_at->timestamp]);
        }

        return is_file(public_path('profile.webp')) ? asset('profile.webp') : null;
    }
}
