<?php

namespace App\Http\Requests;

use App\Models\Certificate;
use App\Models\PortfolioProfile;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordEventRequest extends FormRequest
{
    public function rules(): array
    {
        $targets = [
            'project' => $this->input('event') === 'project' ? Project::published()->pluck('title')->all() : [],
            'social' => $this->input('event') === 'social' ? $this->socialTargets() : [],
            'certificate' => $this->input('event') === 'certificate' ? Certificate::published()->pluck('title')->all() : [],
        ];
        $event = is_string($this->input('event')) ? $this->input('event') : '';
        $allowed = $targets[$event] ?? null;

        return [
            'event' => ['required', 'string', Rule::in(['page', ...array_keys($targets)])],
            'target' => $allowed === null ? ['prohibited'] : ['required', 'string', 'max:255', Rule::in($allowed)],
            'source' => ['nullable', 'string', Rule::in(['Google', 'LinkedIn', 'Instagram', 'GitHub', 'Lainnya', 'Langsung'])],
        ];
    }

    private function socialTargets(): array
    {
        $profile = PortfolioProfile::current();
        $labels = array_column(array_filter($profile->footerSettings()['socials'], fn ($item) => ! empty($item['url']) && ($item['visible'] ?? true)), 'label');
        $contact = $profile->publicContact();
        foreach (['linkedin' => 'LinkedIn', 'github' => 'GitHub'] as $key => $label) {
            if (! empty($contact[$key])) {
                $labels[] = $label;
            }
        }

        return $labels;
    }
}
