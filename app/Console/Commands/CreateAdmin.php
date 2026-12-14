<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'hrms:create-admin {email} {--name=HR Administrator}';

    protected $description = 'Create an administrator using a password entered privately';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $password = $this->secret('Choose a password (at least 12 characters)');
        $data = ['email' => $email, 'name' => $this->option('name'), 'password' => $password];
        $validator = Validator::make($data, ['email' => 'required|email|max:255|unique:users,email', 'name' => 'required|string|max:255', 'password' => 'required|string|min:12|max:255']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $user = new User($data);
        $user->role = 'admin';
        $user->status = 'active';
        $user->save();
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
