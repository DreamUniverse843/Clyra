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
        'password' => Hash::make(Str::random(48)),
        'token_hash' => hash('sha256', $token),
    ])->save();

    $this->line('Account ID: '.$account->id);
    $this->line('Bearer token (shown once): '.$token);

    return 0;
})->purpose('Create a review account or rotate its API token');
