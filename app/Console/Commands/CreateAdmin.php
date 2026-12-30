<?php

namespace App\Console\Commands;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\AccessLog;
use App\Services\AccountMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {username} {email}';

    protected $description = 'Create a new administrator. Email verification is required.';

    public function handle(): int
    {
        $username = $this->argument('username');
        $validator = Validator::make([
            'name' => $username, 'username' => $username, 'email' => $this->argument('email'),
            'password' => $this->secret('Password'), 'password_confirmation' => $this->secret('Repeat password'),
        ], ProfileUpdateRequest::identityRules() + [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $admin = DB::transaction(function () use ($validator) {
            $user = new User($validator->validated());
            $user->is_admin = true;
            $user->save();
            AccessLog::record($user, 'admin.created', $user);

            return $user;
        });
        if (! AccountMail::send(fn () => $admin->sendEmailVerificationNotification())) {
            $this->error('Administrator created. Delivery failed. Sign in and resend the verification link.');

            return self::FAILURE;
        }
        $this->info('Administrator created. Verify the mailbox before login.');

        return self::SUCCESS;
    }
}
