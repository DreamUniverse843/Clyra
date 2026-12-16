<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\AccountPasswords;
use App\Services\Delegation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class TestLoginSeeder extends Seeder
{
    public function run(): void
    {
        $connection = DB::connection();
        $testPath = realpath(database_path('util-test.sqlite'));
        if (! app()->environment('util-test') || $connection->getDriverName() !== 'sqlite'
            || ! $testPath || realpath($connection->getDatabaseName()) !== $testPath) {
            throw new RuntimeException('Test logins require the local test database.');
        }

        $rows = DB::transaction(function (): array {
            if (! Schema::hasTable('util_logins')) {
                Schema::create('util_logins', function (Blueprint $table) {
                    $table->string('role')->primary();
                    $table->foreignId('user_id')->unique()->constrained();
                    $table->foreignId('participation_id')->nullable()->constrained();
                });
            }

            $bindings = DB::table('util_logins')->get()->keyBy('role');
            $scopes = $bindings->isEmpty() ? $this->createCompetition() : [];
            $accounts = [];
            $rows = [];
            foreach (Delegation::LABELS as $role => $label) {
                $binding = $bindings->get($role);
                $scope = $binding ? $binding->participation_id : ($role === 'ALL' ? null : $scopes[Delegation::kind($role)]);
                $user = $binding ? User::findOrFail($binding->user_id) : $this->initialAccount($role, $label);
                $password = AccountPasswords::generate(16);
                $email = strtolower(str_replace('_', '-', $role)).'-'.bin2hex(random_bytes(4)).'@example.test';
                $user->forceFill(['email' => $email, 'password' => $password, 'disabled_at' => null])->save();

                if (! $binding) {
                    DB::table('util_logins')->insert(['role' => $role, 'user_id' => $user->id, 'participation_id' => $scope]);
                }
                $accounts[$role] = $user;
                if (! Delegation::grants($user)->where('role', $role)->where('participation_id', $scope)->exists()) {
                    if ($role === 'ALL') {
                        DB::table('role_grants')->insert(['role' => 'ALL', 'user_id' => $user->id, 'created_at' => now()]);
                    } else {
                        $issuer = match ($role) {
                            'CONTESTANT' => $accounts['SCHOOL_ADMIN'],
                            'SCORE' => $accounts['SCORE_ADMIN'],
                            default => $accounts['ALL'],
                        };
                        Delegation::grant($issuer, $user, $role, $scope);
                    }
                }
                $rows[] = [$label, $role, $user->id, $email, $password];
            }
            DB::table('installation')->whereNull('installed_at')->update(['installed_at' => now()]);

            return $rows;
        }, 3);

        $this->command->info('本次启动的测试账户（重启后登录邮箱与密码会更新）');
        $this->command->table(['角色', '授权', 'UID', '登录邮箱', '密码'], $rows);
    }

    private function initialAccount(string $role, string $label): User
    {
        $legacy = match ($role) {
            'ALL' => 'admin',
            'SCORE' => 'reviewer',
            default => null,
        };
        if ($legacy) {
            $email = "clyra-test-$legacy@example.test";
            $user = User::where('email', $email)->where('role', $legacy)->first();
            $original = substr(hash_hmac('sha256', $email, config('app.key')), 0, 24);
            if ($user && Hash::check($original, $user->password)) {
                return $user;
            }
        }

        return new User(['name' => "测试$label"]);
    }

    /** @return array{school:int, score:int} */
    private function createCompetition(): array
    {
        $competition = DB::table('competitions')->insertGetId([
            'name' => '诗词比赛（本地测试）', 'phase' => 'registration', 'required_tasks' => 1,
            'rubric' => json_encode([
                ['key' => 'content', 'label' => '内容', 'max' => 60],
                ['key' => 'form', 'label' => '形式', 'max' => 40],
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $scopes = [];
        foreach (['school' => '测试参赛单位', 'score' => '测试评审单位'] as $kind => $name) {
            DB::table('units')->insertOrIgnore(['name' => $name]);
            $scopes[$kind] = DB::table('participations')->insertGetId([
                'competition_id' => $competition, 'unit_id' => DB::table('units')->where('name', $name)->value('id'), 'kind' => $kind,
            ]);
        }

        return $scopes;
    }
}
