<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'period' => ['sometimes', 'in:1,7,30,90,custom'],
            'start' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:today'],
            'end' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:start', 'before_or_equal:today'],
        ];
    }

    public function range(): array
    {
        $period = $this->validated('period', '30');
        if ($period === 'custom') {
            $end = Carbon::parse($this->validated('end'));
            $start = Carbon::parse($this->validated('start'));
            if ($start->diffInDays($end) > 365) {
                throw ValidationException::withMessages(['end' => 'Pilih maksimal 366 hari.']);
            }

            return [$start, $end];
        }

        return [today()->subDays((int) $period - 1), today()];
    }
}
