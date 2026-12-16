<?php

namespace App\Http\Controllers;

use App\Http\Middleware\InstallationState;
use App\Services\ImageOrientation;
use App\Services\SiteFooter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AppearanceController extends Controller
{
    private const IMAGES = ['logo' => 256, 'favicon' => 64, 'background' => 2560];

    public function index(): View
    {
        return view('clyra.appearance', ['site' => DB::table('installation')->find(1), 'colors' => InstallationState::COLORS]);
    }

    public function image(string $type, string $version): Response
    {
        abort_unless(isset(self::IMAGES[$type]) && config('site.'.$type) === $version, 404);
        $contents = Storage::disk('local')->get("appearance/$version");
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => $type === 'background' ? 'image/jpeg' : 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request): View
    {
        $values = $request->validate(SiteFooter::rules() + ['locale' => 'required|in:zh_CN,en']);

        return view('clyra.shared.footer', ['footerValues' => $values, 'footerLocale' => $values['locale']]);
    }

    public function save(Request $request): RedirectResponse
    {
        $palette = ['required', Rule::in(array_keys(InstallationState::COLORS))];
        $rules = ['navbar_color' => $palette, 'sidebar_color' => $palette, 'sidebar_mode' => 'required|in:dark,light'];
        foreach (self::IMAGES as $type => $size) {
            $rules[$type] = ['bail', 'nullable', 'file', 'max:5120', 'mimes:png,jpg,jpeg,webp', 'dimensions:max_width=4096,max_height=4096'];
        }
        $request->validate($rules + SiteFooter::rules());
        $values = $request->only(['navbar_color', 'sidebar_color', 'sidebar_mode', ...array_keys(SiteFooter::rules())]);
        foreach (['fixed_background', 'hide_intro'] as $flag) {
            $values[$flag] = $request->boolean($flag);
        }

        $written = [];
        try {
            foreach (self::IMAGES as $type => $size) {
                if ($request->hasFile($type)) {
                    $values[$type] = $this->store($type, $request->file($type), $size);
                    $written[] = 'appearance/'.$values[$type];
                } elseif ($request->boolean('remove_'.$type)) {
                    $values[$type] = null;
                }
            }
            $old = DB::transaction(function () use ($values): array {
                $previous = (array) DB::table('installation')->lockForUpdate()->find(1);
                DB::table('installation')->where('id', 1)->update($values);

                return array_filter(array_intersect_key($previous, self::IMAGES, $values));
            }, 3);
        } catch (Throwable $error) {
            Storage::disk('local')->delete($written);
            throw $error;
        }
        foreach ($old as $path) {
            Storage::disk('local')->delete('appearance/'.$path);
        }

        return to_route('appearance')->with('message', __('已更新站点外观。'));
    }

    private function store(string $type, UploadedFile $file, int $size): string
    {
        $source = function_exists('imagecreatefromstring') ? @imagecreatefromstring($file->get()) : false;
        if (! $source) {
            throw ValidationException::withMessages([$type => __('无法读取图片，请换一张图片。')]);
        }
        $source = ImageOrientation::apply($source, $file);
        $background = $type === 'background';
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $size / max($width, $height));
        $image = imagecreatetruecolor($background ? max(1, (int) ($width * $scale)) : $size, $background ? max(1, (int) ($height * $scale)) : $size);
        if (! $background) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $width = $height = min($width, $height);
        }
        imagecopyresampled($image, $source, 0, 0, intdiv(imagesx($source) - $width, 2), intdiv(imagesy($source) - $height, 2), imagesx($image), imagesy($image), $width, $height);
        ob_start();
        try {
            if ($background) {
                imagejpeg($image, null, 88);
            } else {
                imagepng($image);
            }
            $data = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $path = Str::uuid().($background ? '.jpg' : '.png');
        abort_unless($data && Storage::disk('local')->put('appearance/'.$path, $data), 500);

        return $path;
    }
}
