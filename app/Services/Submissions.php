<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class Submissions
{
    public static function fileRule(): string
    {
        $limit = config('site.upload_limit_mb', 100) * 1024;

        return "required|file|max:{$limit}|mimes:pdf,jpg,jpeg,png,mp3,mp4,webm,txt";
    }

    public static function myScopes(User $user): Builder
    {
        return Delegation::scopes(true)->whereIn('p.kind', ['school', 'individual'])
            ->whereIn('p.id', Delegation::grants($user)->where('role', 'CONTESTANT')->select('participation_id'))
            ->addSelect('c.phase', 'c.starts_at', 'c.ends_at', 'c.edition');
    }

    public static function listQuery(): Builder
    {
        $latest = DB::table('materials')->select('entry_id')->selectRaw('max(id) as latest_id, count(*) as files')->groupBy('entry_id');
        $progress = DB::table('review_tasks as t')
            ->leftJoin('assignments as a', fn ($join) => $join->on('a.review_task_id', '=', 't.id')->whereNull('a.revoked_at'))
            ->leftJoin('scores as s', 's.assignment_id', '=', 'a.id')
            ->select('t.entry_id')->selectRaw('count(*) as tasks, count(a.id) as assigned, count(s.id) as completed')->groupBy('t.entry_id');

        return DB::table('entries as e')->join('competitions as c', 'c.id', '=', 'e.competition_id')
            ->leftJoin('participations as p', 'p.id', '=', 'e.participation_id')
            ->leftJoinSub($latest, 'versions', 'versions.entry_id', '=', 'e.id')
            ->leftJoin('materials as m', 'm.id', '=', 'versions.latest_id')
            ->leftJoinSub($progress, 'progress', 'progress.entry_id', '=', 'e.id')
            ->select('e.id', 'p.kind as registration_kind', 'e.title', 'e.current_code', 'e.participation_id', 'c.name as competition', 'c.required_tasks',
                'm.id as material_id', 'm.state', 'm.reason', 'm.created_at as submitted_at', 'e.published_average', 'e.published_at', 'e.feedback')
            ->selectRaw('coalesce(versions.files, 0) as files, coalesce(progress.tasks, 0) as tasks, coalesce(progress.assigned, 0) as assigned, coalesce(progress.completed, 0) as completed')
            ->orderByDesc('e.updated_at')->orderBy('e.current_code');
    }

    public static function status(object $entry): string
    {
        return match (true) {
            $entry->published_at !== null => __('成绩已发布'),
            ! $entry->material_id => __('待补材料'),
            $entry->state === 'returned' => __('退回修改'),
            $entry->state === 'pending' => $entry->registration_kind === 'individual' ? __('待赛务审核') : __('待老师审核'),
            $entry->completed >= $entry->required_tasks => __('已评齐，待发布'),
            $entry->assigned > 0 => __('评审中'),
            $entry->tasks > 0 => __('待分派'),
            default => __('已通过，待送审'),
        };
    }

    public static function assertOpen(object $competition): void
    {
        if (! CompetitionSchedule::acceptsSubmissions($competition)) {
            throw ValidationException::withMessages(['material' => __('当前不在报名投稿时间内。')]);
        }
    }

    /** @return array{entry_id:string, id:int, sha256:string, code:string} */
    public static function submit(User $user, int $scope, string $title, UploadedFile $file, ?string $entry): array
    {
        $participation = self::myScopes($user)->where('p.id', $scope)->first() ?? abort(403);
        self::assertOpen($participation);

        return self::store($file, function () use ($user, $scope, $title, $entry, $participation): object {
            $competition = DB::table('competitions')->lockForUpdate()->find($participation->competition_id);
            self::assertOpen($competition);
            abort_unless(self::myScopes($user)->where('p.id', $scope)->exists(), 403);

            if ($entry) {
                $record = DB::table('entries')->where('contestant_id', $user->id)->where('participation_id', $scope)
                    ->lockForUpdate()->find($entry) ?? abort(404);
                $state = DB::table('materials')->where('entry_id', $entry)->latest('id')->value('state');
                abort_unless($state === 'returned', 409, __('只能重交已退回的作品。'));
                DB::table('entries')->where('id', $entry)->update(['title' => $title]);

                return $record;
            }

            $entry = (string) Str::uuid();
            $code = 'A-'.strtoupper(bin2hex(random_bytes(6)));
            $values = ['competition_id' => $competition->id, 'created_at' => now(), 'updated_at' => now()];
            DB::table('entries')->insert($values + [
                'id' => $entry, 'title' => $title, 'contestant_id' => $user->id,
                'participation_id' => $scope, 'current_code' => $code,
            ]);
            DB::table('entry_codes')->insert($values + ['entry_id' => $entry, 'code' => $code]);

            return DB::table('entries')->find($entry);
        });
    }

    /** @return array{entry_id:string, id:int, sha256:string, code:string} */
    public static function upload(string $entry, UploadedFile $file): array
    {
        return self::store($file, function () use ($entry): object {
            $record = DB::table('entries')->lockForUpdate()->find($entry) ?? abort(404);
            if ($record->contestant_id) {
                self::assertOpen(DB::table('competitions')->find($record->competition_id));
            }

            return $record;
        });
    }

    /** @return array{entry_id:string, id:int, sha256:string, code:string} */
    private static function store(UploadedFile $file, callable $resolveEntry): array
    {
        abort_if(! $file->getSize(), 422, __('文件不能为空。'));
        $mime = $file->getMimeType();
        $disk = Storage::disk('local');
        $path = 'review-materials/'.$file->hashName();
        try {
            if (in_array($mime, ['image/png', 'image/jpeg'], true)) {
                $size = @getimagesize($file->getPathname());
                if (! $size || $size[0] * $size[1] > 16000000) {
                    throw ValidationException::withMessages(['material' => __('请上传有效的图片，最多 1600 万像素。')]);
                }
                if (! function_exists('imagecreatefromstring')) {
                    throw ValidationException::withMessages(['material' => __('服务器需要启用 PHP GD 扩展才能处理图片。')]);
                }
                $image = @imagecreatefromstring($file->getContent());
                if (! $image) {
                    throw ValidationException::withMessages(['material' => __('图片解码失败。')]);
                }
                $image = ImageOrientation::apply($image, $file);
                $disk->makeDirectory('review-materials');
                imagesavealpha($image, true);
                $saved = $mime === 'image/png' ? imagepng($image, $disk->path($path)) : imagejpeg($image, $disk->path($path), 95);
            } else {
                $saved = $file->storeAs('review-materials', $file->hashName(), 'local');
            }
            abort_unless($saved && $disk->size($path) > 0, 500, __('材料保存失败。'));
            $sha256 = hash_file('sha256', $disk->path($path));

            return DB::transaction(function () use ($resolveEntry, $path, $sha256, $mime): array {
                $record = $resolveEntry();
                self::assertUnpublished($record);
                if ($record->contestant_id) {
                    self::assertBeforeReview($record->id);
                }
                $id = DB::table('materials')->insertGetId([
                    'entry_id' => $record->id, 'path' => $path, 'sha256' => $sha256, 'mime' => $mime,
                    'state' => $record->contestant_id ? 'pending' : 'approved', 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('entries')->where('id', $record->id)->update(['updated_at' => now()]);

                return ['entry_id' => $record->id, 'id' => $id, 'sha256' => $sha256, 'code' => $record->current_code];
            }, 3);
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }
    }

    public static function assertBeforeReview(string $entry): void
    {
        abort_if(DB::table('review_tasks')->where('entry_id', $entry)->exists(), 409, __('已生成评审任务，作品已锁定。'));
    }

    public static function assertUnpublished(object $entry): void
    {
        abort_if($entry->published_at !== null, 409, __('成绩已发布，请先撤回发布。'));
    }

    public static function assertIndependent(object $entry, int $reviewer, ?int $reviewScope): void
    {
        if (! $entry->participation_id) {
            return;
        }
        $unit = DB::table('participations')->where('id', $entry->participation_id)->value('unit_id');
        $sameUnit = $unit !== null && DB::table('participations')->where('unit_id', $unit)->where(function ($query) use ($reviewScope, $reviewer) {
            $query->where('id', $reviewScope)->orWhereIn('id', DB::table('role_grants')
                ->where('user_id', $reviewer)->whereNull('revoked_at')->select('participation_id'));
        })->exists();
        abort_if($entry->contestant_id === $reviewer || $sameUnit, 409, __('评审员须回避本人和同单位作品。'));
    }
}
