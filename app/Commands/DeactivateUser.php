<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;

class DeactivateUser extends BaseCommand
{
    protected $group       = 'Users';
    protected $name        = 'users:deactivate';
    protected $description = 'Marks a user account as inactive so it is excluded from administrator emails.';
    protected $usage       = 'users:deactivate <email>';
    protected $arguments   = ['email' => 'Login email of the account to deactivate.'];

    public function run(array $params)
    {
        $email = strtolower(trim((string) ($params[0] ?? CLI::prompt('Email of the account to deactivate', null, 'required'))));

        $user = (new UserModel())->findByCredentials(['email' => $email]);
        if (! $user instanceof User) {
            CLI::error('No account found with email ' . $email);

            return EXIT_ERROR;
        }

        if (! $user->active) {
            CLI::write($email . ' is already inactive.', 'yellow');

            return EXIT_SUCCESS;
        }

        $user->deactivate();
        CLI::write($email . ' is now inactive and will no longer receive administrator emails.', 'green');

        return EXIT_SUCCESS;
    }
}
