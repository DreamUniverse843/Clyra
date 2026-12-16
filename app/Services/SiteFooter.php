<?php

namespace App\Services;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiteFooter
{
    public const CREDITS = [
        'powered' => '由 :project 强力驱动',
        'heart' => '用 ❤ 和 :project 搭建',
        'built' => '使用 :project 搭建',
        'name' => ':project',
        'hidden' => '隐藏项目署名',
    ];

    public static function rules(): array
    {
        $credit = ['sometimes', 'required', Rule::in(array_keys(self::CREDITS))];

        return ['footer' => 'nullable|string|max:2000', 'footer_en' => 'nullable|string|max:2000',
            'footer_credit' => $credit, 'footer_credit_en' => $credit];
    }

    /** @return array{text:HtmlString,credit:HtmlString} */
    public static function render(array $values, string $locale): array
    {
        $text = ($locale === 'en' ? ($values['footer_en'] ?? null) : null) ?: ($values['footer'] ?? null);
        $style = $values[$locale === 'en' ? 'footer_credit_en' : 'footer_credit'] ?? 'powered';
        $project = '<a href="https://github.com/DreamUniverse843/Clyra" target="_blank" rel="noopener noreferrer">Clyra</a>';
        $credit = $style === 'hidden' ? '' : __(self::CREDITS[$style], ['project' => $project], $locale);
        $markdown = strtr($text ?? '© {year} {site_name}', [
            '{year}' => now()->format('Y'),
            '{site_name}' => addcslashes(config('app.name'), '\\[]()*_~'),
            '{site_url}' => config('site.url') ?: url('/'),
        ]);
        $html = Str::inlineMarkdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);

        return ['text' => new HtmlString($html), 'credit' => new HtmlString($credit)];
    }
}
