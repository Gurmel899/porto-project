<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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
            return Storage::disk('local')->exists($this->icon) ? route('skill.icon', $this) : null;
        }

        return is_file(public_path('icons/skills/'.$this->icon)) ? asset('icons/skills/'.$this->icon) : null;
    }
}
