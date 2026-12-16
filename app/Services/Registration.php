<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Registration
{
    public const MODES = ['both' => '个人与集体均可报名', 'individual' => '仅个人报名', 'school' => '仅集体报名'];

    public static function canJoin(User $user): bool
    {
        $roles = Delegation::grants($user)->pluck('role');

        return $roles->isEmpty() || $roles->contains('CONTESTANT');
    }

    public static function manages(User $user, object $competition): bool
    {
        return $competition->manager_id === $user->id || Delegation::has($user, 'ALL');
    }

    public static function schoolGrant(User $user, int $scope): ?object
    {
        return Delegation::grants($user)->where('role', 'SCHOOL_ADMIN')->where('participation_id', $scope)->first();
    }

    /** @return array{scope:?int,code:?string,available:bool} */
    public static function details(object $competition, ?int $school = null): array
    {
        $scope = $school ?? DB::table('participations')->where('competition_id', $competition->id)->where('kind', 'individual')->value('id');
        $secret = $scope ? DB::table('registration_codes')->where('participation_id', $scope)->value('secret') : null;

        return ['scope' => $scope, 'code' => $secret ? Crypt::decryptString($secret) : null,
            'available' => in_array($competition->registration_mode, ['both', $school ? 'school' : 'individual'], true)];
    }

    private static function digest(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    public static function issue(User $actor, int $competition, ?int $school, bool $remove): void
    {
        DB::transaction(function () use ($actor, $competition, $school, $remove): void {
            $event = DB::table('competitions')->lockForUpdate()->find($competition) ?? abort(404);
            if ($school !== null) {
                abort_unless(DB::table('participations')->where('competition_id', $competition)->where('kind', 'school')->where('id', $school)->exists()
                    && self::schoolGrant($actor, $school), 403);
            } else {
                abort_unless(self::manages($actor, $event), 403);
            }
            $details = self::details($event, $school);
            $scope = $details['scope'];
            if ($remove) {
                DB::table('registration_codes')->where('participation_id', $scope)->delete();

                return;
            }
            abort_unless($details['available'], 403);
            $scope ??= DB::table('participations')->insertGetId(['competition_id' => $competition, 'kind' => 'individual']);
            do {
                $code = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
                $digest = self::digest($code);
            } while (DB::table('registration_codes')->where('digest', $digest)->exists());
            DB::table('registration_codes')->updateOrInsert(['participation_id' => $scope], [
                'issuer_id' => $actor->id, 'digest' => $digest, 'secret' => Crypt::encryptString($code), 'created_at' => now('UTC'),
            ]);
        }, 3);
    }

    public static function preview(User $user, string $code): object
    {
        return self::resolve($user, self::digest($code));
    }

    private static function resolve(User $user, string $digest): object
    {
        abort_unless(self::canJoin($user), 403);
        $item = DB::table('registration_codes as r')->join('participations as p', 'r.participation_id', '=', 'p.id')
            ->join('competitions as c', 'c.id', '=', 'p.competition_id')->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->where('r.digest', $digest)->first(['r.digest', 'r.issuer_id', 'r.participation_id', 'p.kind', 'u.name as unit',
                'c.id', 'c.manager_id', 'c.registration_mode', 'c.phase', 'c.starts_at', 'c.ends_at', 'c.name', 'c.edition']);
        $issuer = $item ? User::whereNull('disabled_at')->find($item->issuer_id) : null;
        if (! $issuer || ! in_array($item->registration_mode, ['both', $item->kind], true)
            || ($item->kind === 'school' ? ! self::schoolGrant($issuer, $item->participation_id) : ! self::manages($issuer, $item))) {
            throw ValidationException::withMessages(['code' => __('报名口令无效或已停用，请向发放人核对。')]);
        }
        if (! CompetitionSchedule::acceptsSubmissions($item)) {
            throw ValidationException::withMessages(['code' => __('比赛尚未开放报名或报名已结束。')]);
        }
        self::assertAvailable($user, $item->id);

        return $item;
    }

    public static function assertAvailable(User $user, int $competition, ?int $sameScope = null): void
    {
        $otherScopes = DB::table('participations')->where('competition_id', $competition)
            ->when($sameScope, fn ($query) => $query->where('id', '!=', $sameScope))->select('id');
        if (Delegation::grants($user)->where('role', 'CONTESTANT')->whereIn('participation_id', $otherScopes)->exists()
            || DB::table('entries')->where('contestant_id', $user->id)->whereIn('participation_id', $otherScopes)->exists()) {
            throw ValidationException::withMessages(['code' => __('已报名或已提交过该比赛的作品。如需变更身份，请联系管理员。')]);
        }
    }

    public static function confirm(User $user, array $preview): string
    {
        return DB::transaction(function () use ($user, $preview): string {
            DB::table('installation')->lockForUpdate()->find(1);
            DB::table('competitions')->lockForUpdate()->find($preview['id']);
            $item = self::resolve($user, $preview['digest']);
            if ((array) $item !== $preview) {
                throw ValidationException::withMessages(['code' => __('比赛信息已更新，请重新核对后报名。')]);
            }
            $issuer = User::findOrFail($item->issuer_id);
            $parent = $item->kind === 'school' ? self::schoolGrant($issuer, $item->participation_id) : null;
            DB::table('role_grants')->insert([
                'user_id' => $user->id, 'role' => 'CONTESTANT', 'participation_id' => $item->participation_id,
                'parent_id' => $parent?->id, 'granted_by' => $issuer->id, 'created_at' => now(),
            ]);

            return $item->name;
        }, 3);
    }
}
