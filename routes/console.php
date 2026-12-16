<?php

use App\Models\User;
use App\Services\Delegation;
use App\Services\Mailbox;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('clyra:mail-sync', function (Mailbox $mailbox): int {
    try {
        $result = $mailbox->sync();
    } catch (Throwable) {
        $this->error('Mailbox sync interrupted. Check POP3 settings and connectivity.');

        return 1;
    }
    if ($result === null) {
        $this->info('Mailbox disabled or already syncing.');

        return 0;
    }
    $this->info("Received {$result['received']}, failed replies {$result['failed']}.");

    return $result['failed'] ? 1 : 0;
})->purpose('Collect POP3 messages and send enabled receipts');

Schedule::command('clyra:mail-sync')->everyFiveMinutes()->withoutOverlapping(15);

Artisan::command('clyra:account {email} {--name=} {--role=} {--scope=}', function (): int {
    $email = $this->argument('email');
    $role = $this->option('role');
    $role = ['admin' => 'ALL', 'reviewer' => 'SCORE'][$role] ?? $role;

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ($role && ! isset(Delegation::LABELS[$role]))) {
        $this->error('Provide a valid email and role.');

        return 1;
    }

    $token = bin2hex(random_bytes(32));
    $account = User::query()->firstOrNew(['email' => $email]);
    $scope = $this->option('scope');
    if ($role && $role !== 'ALL') {
        $kind = Delegation::kind($role);
        if (! DB::table('participations')->where('id', $scope)->where('kind', $kind)->exists()) {
            $this->error('Provide a matching competition participation ID with --scope.');

            return 1;
        }
    } elseif ($scope) {
        $this->error('A scope requires a unit role.');

        return 1;
    }
    DB::transaction(function () use ($account, $role, $scope, $token, $email) {
        DB::table('installation')->lockForUpdate()->find(1);
        $account->forceFill([
            'name' => $this->option('name') ?: ($account->name ?: $email),
            'password' => $account->password ?: Hash::make(Str::random(48)),
            'token_hash' => hash('sha256', $token),
        ])->save();
        if ($role) {
            $grant = ['user_id' => $account->id, 'role' => $role, 'participation_id' => $scope, 'parent_id' => null];
            if (! DB::table('role_grants')->where($grant)->whereNull('revoked_at')->exists()) {
                DB::table('role_grants')->insert($grant + ['created_at' => now()]);
            }
            if ($role === 'ALL') {
                DB::table('installation')->whereNull('installed_at')->update(['installed_at' => now(), 'setup_token_hash' => null]);
            }
        }
    }, 3);

    $this->line('Account ID: '.$account->id);
    $this->line('Bearer token (shown once): '.$token);

    return 0;
})->purpose('Create a review account or rotate its API token');

Artisan::command('clyra:web-password {email}', function (): int {
    $account = User::query()->where('email', $this->argument('email'))->first();
    if (! $account) {
        $this->error('Create the account with clyra:account first.');

        return 1;
    }

    $password = $this->secret('Web password (at least 12 characters)');
    $confirmation = $this->secret('Repeat web password');
    if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
        $this->error('Passwords must match and be between 12 and 72 bytes.');

        return 1;
    }

    $account->forceFill(['password' => Hash::make($password)])->save();
    $this->info('Web password updated.');

    return 0;
})->purpose('Set the web login password without changing the API token');

Artisan::command('clyra:setup-token', function (): int {
    $token = bin2hex(random_bytes(24));
    $updated = DB::table('installation')->where('id', 1)->whereNull('installed_at')
        ->update(['setup_token_hash' => hash('sha256', $token)]);
    if (! $updated) {
        $this->error('系统已初始化。');

        return 1;
    }
    $this->line($token);

    return 0;
})->purpose('Generate a one-time first installation credential');
