<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Communications
{
    public const KINDS = ['message' => '站内信', 'announcement' => '公开公告', 'both' => '公告并群发站内信'];

    public const RECEIVERS = ['uid' => '指定 UID', 'email' => '指定邮箱', 'role' => '指定角色', 'normal' => '普通用户', 'all' => '全站用户'];

    public const STATES = ['draft' => '草稿', 'published' => '已发布', 'withdrawn' => '已撤回'];

    public static function inbox(User $user): Builder
    {
        return DB::table('message_recipients as r')->join('communications as c', 'c.id', '=', 'r.communication_id')
            ->where('r.user_id', $user->id)->where('c.status', 'published')
            ->select('c.id', 'c.title', 'c.title_en', 'c.published_at', 'r.read_at')
            ->orderByDesc('c.published_at')->orderByDesc('c.id');
    }

    public static function announcement(): ?object
    {
        return DB::table('communications')->whereIn('kind', ['announcement', 'both'])->where('status', 'published')
            ->latest('published_at')->latest('id')->first(['title', 'title_en', 'content', 'content_en', 'published_at']);
    }

    public static function title(object $item): string
    {
        return app()->isLocale('en') && $item->title_en ? $item->title_en : $item->title;
    }

    public static function render(object $item): string
    {
        $text = app()->isLocale('en') && $item->content_en ? $item->content_en : $item->content;

        return Str::markdown($text, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }

    /** @param array{receiver:string, target:?string} $audience */
    public static function deliver(int $id, array $audience): void
    {
        $target = $audience['target'];
        $users = DB::table('users')->whereNull('disabled_at');
        $grants = DB::table('role_grants')->whereNull('revoked_at')->select('user_id');
        match ($audience['receiver']) {
            'normal' => $users->whereNotIn('id', $grants->where('role', 'ALL')),
            'uid' => $users->where('id', $target),
            'email' => $users->where('email', $target),
            'role' => $users->whereIn('id', $grants->where('role', $target)),
            'all' => null,
        };

        $count = DB::table('message_recipients')->insertUsing(
            ['communication_id', 'user_id'],
            $users->selectRaw('? as communication_id', [$id])->addSelect('id')
        );
        if ($count === 0) {
            throw ValidationException::withMessages(['receiver' => __('没有符合条件的可用账户。')]);
        }
    }
}
