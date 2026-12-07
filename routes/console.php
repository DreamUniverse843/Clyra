<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

Artisan::command('clyra:account {email} {--name=} {--role=reviewer}', function (): int {
    $email = $this->argument('email');
    $role = $this->option('role');

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! in_array($role, ['admin', 'reviewer'], true)) {
        $this->error('Provide a valid email and role (admin or reviewer).');

        return 1;
    }

    $token = bin2hex(random_bytes(32));
    $account = User::query()->firstOrNew(['email' => $email]);
    $account->forceFill([
        'name' => $this->option('name') ?: ($account->name ?: $email),
        'role' => $role,
        'password' => $account->password ?: Hash::make(Str::random(48)),
        'token_hash' => hash('sha256', $token),
    ])->save();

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
