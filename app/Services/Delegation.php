<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Delegation
{
    public const LABELS = ['ALL' => '系统管理员', 'SCORE_ADMIN' => '评审单位管理员', 'SCORE' => '评审员', 'SCHOOL_ADMIN' => '参赛单位管理员', 'CONTESTANT' => '选手'];

    public static function kind(string $role): string
    {
        return in_array($role, ['SCHOOL_ADMIN', 'CONTESTANT'], true) ? 'school' : 'score';
    }

    public static function scopes(bool $includeIndividuals = false): Builder
    {
        return DB::table('participations as p')->leftJoin('units as u', 'u.id', '=', 'p.unit_id')->when(! $includeIndividuals, fn ($query) => $query->whereNotNull('p.unit_id'))->join('competitions as c', 'c.id', '=', 'p.competition_id')
            ->select('p.*', 'u.name as unit', 'c.name as competition')->orderBy('c.name')->orderBy('u.name');
    }

    public static function grants(User $user): Builder
    {
        return DB::table('role_grants')->where('user_id', $user->id)->whereNull('revoked_at')->whereIn('user_id', User::query()->whereNull('disabled_at')->select('id'));
    }

    public static function has(User $user, string $role): bool
    {
        return self::grants($user)->where('role', $role)->exists();
    }

    public static function scope(User $user, int $id, array $roles): object
    {
        $scope = DB::table('participations')->find($id) ?? abort(404);
        if ($scope->kind === 'individual') {
            abort_unless(in_array('SCHOOL_ADMIN', $roles, true) && Registration::manages($user, DB::table('competitions')->find($scope->competition_id)), 403);
        } elseif (! self::has($user, 'ALL')) {
            abort_unless(self::grants($user)->where('participation_id', $id)->whereIn('role', $roles)->exists(), 403);
        }

        return $scope;
    }

    public static function grant(User $actor, User $target, string $role, ?int $scope): void
    {
        DB::transaction(function () use ($actor, $target, $role, $scope) {
            DB::table('installation')->lockForUpdate()->find(1);
            $parent = null;
            if (! self::has($actor, 'ALL')) {
                $manager = match ($role) {
                    'SCORE' => 'SCORE_ADMIN',
                    'CONTESTANT' => 'SCHOOL_ADMIN',
                    default => abort(403),
                };
                abort_unless($scope, 403);
                $parent = self::grants($actor)->where('role', $manager)->where('participation_id', $scope)->first() ?? abort(403);
            }
            abort_unless(isset(self::LABELS[$role]), 422);
            if ($role === 'ALL' || ($role === 'CONTESTANT' && $scope === null)) {
                abort_if($scope !== null, 422);
            } else {
                $kind = self::kind($role);
                $area = DB::table('participations')->where('kind', $kind)->find($scope) ?? abort(422);
                if ($role === 'CONTESTANT') {
                    abort_if(DB::table('competitions')->where('id', $area->competition_id)->value('registration_mode') === 'individual', 422, __('本比赛仅开放个人报名。'));
                    Registration::assertAvailable($target, $area->competition_id, $scope);
                }
            }
            $values = ['user_id' => $target->id, 'role' => $role, 'participation_id' => $scope, 'parent_id' => $parent?->id];
            if (! DB::table('role_grants')->where($values)->whereNull('revoked_at')->exists()) {
                DB::table('role_grants')->insert($values + ['granted_by' => $actor->id, 'created_at' => now()]);
            }
        }, 3);
    }

    public static function revoke(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            DB::table('installation')->lockForUpdate()->find(1);
            $grant = DB::table('role_grants')->whereNull('revoked_at')->find($id) ?? abort(404);
            if (! self::has($actor, 'ALL')) {
                abort_unless($grant->parent_id && self::grants($actor)->whereIn('role', ['SCORE_ADMIN', 'SCHOOL_ADMIN'])->where('id', $grant->parent_id)->exists(), 403);
            }
            if ($grant->role === 'ALL') {
                abort_unless(DB::table('role_grants')->where('role', 'ALL')->whereNull('revoked_at')->where('user_id', '!=', $grant->user_id)->whereIn('user_id', User::query()->whereNull('disabled_at')->select('id'))->exists(), 409, __('必须保留一名系统管理员。'));
            }
            DB::table('role_grants')->whereNull('revoked_at')->where(fn ($q) => $q->where('id', $id)->orWhere('parent_id', $id))->update(['revoked_at' => now()]);
        }, 3);
    }

    public static function assignments(User $user): Builder
    {
        return DB::table('assignments')->join('review_tasks', 'review_tasks.id', '=', 'assignments.review_task_id')
            ->where('assignments.user_id', $user->id)->whereNull('assignments.revoked_at')
            ->whereExists(function ($q) use ($user) {
                $q->selectRaw('1')->from('role_grants as g')->where('g.user_id', $user->id)->where('g.role', 'SCORE')->whereNull('g.revoked_at')
                    ->where(fn ($s) => $s->whereColumn('g.participation_id', 'review_tasks.participation_id')
                        ->orWhere(fn ($legacy) => $legacy->whereNull('g.participation_id')->whereNull('review_tasks.participation_id')));
            });
    }
}
