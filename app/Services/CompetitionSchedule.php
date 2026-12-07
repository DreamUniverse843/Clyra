<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CompetitionSchedule
{
    public const PHASES = ['draft' => '草稿', 'registration' => '报名中', 'review' => '评审中', 'closed' => '已结束', 'archived' => '已归档'];

    public static function rules(): array
    {
        return [
            'edition' => 'nullable|string|max:100',
            'phase' => ['sometimes', 'required', Rule::in(array_keys(self::PHASES))],
            'starts_at' => 'required_with:ends_at|nullable|date_format:Y-m-d\TH:i',
            'ends_at' => 'required_with:starts_at|nullable|date_format:Y-m-d\TH:i|after:starts_at',
        ];
    }

    public static function normalize(array $data): array
    {
        foreach (['starts_at', 'ends_at'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = Carbon::createFromFormat('!Y-m-d\TH:i', $data[$key], config('app.timezone'))->utc()->format('Y-m-d H:i:s');
            }
        }

        return $data;
    }

    public static function display(?string $value, string $format = 'Y-m-d H:i'): string
    {
        return $value ? Carbon::parse($value, 'UTC')->setTimezone(config('app.timezone'))->format($format) : '';
    }
}
