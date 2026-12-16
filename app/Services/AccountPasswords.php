<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountPasswords
{
    public static function generate(int $length): string
    {
        $groups = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789'];
        $alphabet = implode('', $groups);
        $characters = [];
        foreach ($groups as $group) {
            $characters[] = $group[random_int(0, strlen($group) - 1)];
        }
        while (count($characters) < $length) {
            $characters[] = $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        for ($i = count($characters) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$characters[$i],$characters[$j]] = [$characters[$j], $characters[$i]];
        }

        return implode('', $characters);
    }

    public static function provision(User $actor, array $data): array
    {
        return DB::transaction(function () use ($actor, $data) {
            DB::table('installation')->lockForUpdate()->find(1);
            $user = User::where('email', $data['email'])->first();
            if ($user && ($data['new_user'] ?? false)) {
                throw ValidationException::withMessages(['email' => __('此邮箱已存在，请在用户列表中管理该账户。')]);
            }
            $password = null;
            if (! $user) {
                $password = $data['password'] ?? self::generate($data['length'] ?? 16);
                $user = User::create(['email' => $data['email'], 'name' => ($data['name'] ?? null) ?: $data['email'], 'password' => $password]);
            }
            Delegation::grant($actor, $user, $data['role'], $data['participation_id'] ?? null);

            return [$user, $password];
        }, 3);
    }

    public static function reset(User $actor, User $target, int $length): string
    {
        abort_unless(Delegation::has($actor, 'ALL'), 403);
        $password = self::generate($length);
        $target->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        return $password;
    }
}
