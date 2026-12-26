<?php

namespace App\Models;

use App\Services\MediaFile;
use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    protected $fillable = ['name', 'position', 'visible'];

    protected function casts(): array
    {
        return ['visible' => 'boolean', 'archived' => 'boolean'];
    }

    public function iconUrl(): ?string
    {
        if (! $this->icon) {
            return null;
        }
        if (str_starts_with($this->icon, 'skills/')) {
            return MediaFile::local($this->icon, 'skills', MediaFile::IMAGE_TYPES) ? route('skill.icon', $this) : null;
        }

        if (! preg_match('/\A[A-Za-z0-9_-]+\.(svg|png|jpg|jpeg|webp)\z/D', $this->icon)) {
            return null;
        }

        return MediaFile::bundled('icons/skills/'.$this->icon, ['image/svg+xml', ...MediaFile::IMAGE_TYPES])
            ? asset('icons/skills/'.$this->icon) : null;
    }
}
