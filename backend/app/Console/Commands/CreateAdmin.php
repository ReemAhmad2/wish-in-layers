<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'site:admin {email?}';

    protected $description = 'Create a dashboard account, or reset its password';

    public function handle(): int
    {
        $email = $this->argument('email') ?? text('Email', required: true);
        $password = password('Password (8+ characters)', required: true);

        $validator = Validator::make(compact('email', 'password'), ['email' => 'email', 'password' => 'string|min:8']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], ['name' => 'Admin', 'password' => $password]);
        $this->info("Dashboard account ready: {$email}");

        return self::SUCCESS;
    }
}
