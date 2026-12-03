<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates the first administrator on a fresh server (no demo accounts in
 * production), or changes the role of an existing account.
 */
class CreateAdmin extends Command
{
    protected $signature = 'engine:admin
        {email : Email address of the account}
        {--name= : Display name (defaults to the start of the email)}
        {--password= : Password; a random one is generated and shown when omitted}
        {--role=admin : admin, editor or user}';

    protected $description = 'Create an administrator (or editor) account, or change the role of an existing one';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $role = Role::tryFrom((string) $this->option('role'));
        $password = $this->option('password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'max:255'], 'password' => ['nullable', 'string', 'min:8']],
        );
        if ($validator->fails() || $role === null) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            if ($role === null) {
                $this->error('The role must be admin, editor or user.');
            }

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        $generated = $password === null && $user === null ? Str::password(16, symbols: false) : null;

        if ($user === null) {
            $user = new User([
                'name' => $this->option('name') ?: Str::before($email, '@'),
                'email' => $email,
            ]);
            $user->email_verified_at = now();
        } elseif ($this->option('name')) {
            $user->name = $this->option('name');
        }

        if ($password !== null || $generated !== null) {
            $user->password = Hash::make($password ?? $generated);
        }
        $user->role = $role; // not mass assignable on purpose
        $existed = $user->exists;
        $user->save();

        $this->info(($existed ? 'Updated' : 'Created')." {$user->email} with the {$role->value} role.");
        if ($generated !== null) {
            $this->line("Password: <comment>{$generated}</comment> (shown once; change it after logging in)");
        }

        return self::SUCCESS;
    }
}
