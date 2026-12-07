<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TestLoginSeeder extends Seeder
{
    public function run(): void
    {
        $connection = DB::connection();
        if (! app()->environment('util-test') || $connection->getDriverName() !== 'sqlite'
            || realpath($connection->getDatabaseName()) !== realpath(database_path('util-test.sqlite'))) {
            throw new \RuntimeException('Test logins require the local test database.');
        }

        foreach (['admin' => '管理员', 'reviewer' => '评审员'] as $role => $label) {
            $email = "clyra-test-$role@example.test";
            $password = substr(hash_hmac('sha256', $email, config('app.key')), 0, 24);
            $user = User::query()->where('email', $email)->first();
            if (! $user) {
                $user = new User;
                $user->forceFill(compact('email', 'role', 'password') + ['name' => "测试$label"])->save();
            }

            if (! DB::table('role_grants')->where('user_id', $user->id)->exists() && $user->wasRecentlyCreated) {
                DB::table('role_grants')->insert(['user_id' => $user->id, 'role' => $role === 'admin' ? 'ALL' : 'SCORE', 'created_at' => now()]);
            }
            $hint = $user->role === $role && Hash::check($password, $user->password)
                ? "密码 $password" : '已有账号，请使用自行设置的凭据';
            $this->command->line("$label  $email  $hint");
        }
        DB::table('installation')->whereNull('installed_at')->update(['installed_at' => now()]);
    }
}
