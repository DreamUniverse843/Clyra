<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Delegation;
use GdImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AvatarController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        abort_unless($request->user()->is($user) || Delegation::has($request->user(), 'ALL'), 404);
        abort_unless($user->avatar_path, 404);
        $image = Storage::disk('local')->get($user->avatar_path);
        abort_if($image === null, 404);

        return response($image, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['avatar' => ['bail', 'required', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096']], [
            'avatar.required' => '请选择头像文件。',
            'avatar.max' => '头像不能超过 2 MB。',
            'avatar.mimes' => '请上传 JPG、PNG 或 WebP 图片。',
            'avatar.dimensions' => '请上传宽高均不超过 4096 像素的有效图片。',
        ]);
        if (! function_exists('imagecreatefromstring')) {
            return back()->withErrors(['avatar' => '服务器需要启用 PHP GD 扩展才能处理头像。']);
        }
        $avatar = $this->thumbnail($request->file('avatar'));
        ob_start();
        try {
            imagepng($avatar);
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $path = 'avatars/'.Str::uuid().'.png';
        abort_unless($contents && Storage::disk('local')->put($path, $contents), 500);
        $this->replace($request->user(), $path);

        return to_route('profile')->with('message', '头像已更新。');
    }

    private function thumbnail(UploadedFile $file): GdImage
    {
        $image = @imagecreatefromstring($file->get());
        if (! $image) {
            throw ValidationException::withMessages(['avatar' => '无法读取图片，请换一张图片。']);
        }
        $side = min(imagesx($image), imagesy($image));
        $avatar = imagecreatetruecolor(192, 192);
        imagealphablending($avatar, false);
        imagesavealpha($avatar, true);
        imagecopyresampled($avatar, $image, 0, 0, intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2), 192, 192, $side, $side);
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $avatar;
        }
        $orientation = @exif_read_data($file->getRealPath(), 'IFD0')['Orientation'] ?? 1;
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($avatar, IMG_FLIP_HORIZONTAL);
        }

        return match ($orientation) {
            3, 4 => imagerotate($avatar, 180, 0),
            5, 8 => imagerotate($avatar, 90, 0),
            6, 7 => imagerotate($avatar, -90, 0),
            default => $avatar,
        };
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->replace($request->user(), null);

        return to_route('profile')->with('message', '已恢复默认头像。');
    }

    private function replace(User $owner, ?string $path): void
    {
        try {
            $previous = DB::transaction(function () use ($owner, $path): ?string {
                $user = User::query()->lockForUpdate()->findOrFail($owner->id);
                $previous = $user->avatar_path;
                $user->forceFill(['avatar_path' => $path])->save();

                return $previous;
            }, 3);
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }
    }
}
