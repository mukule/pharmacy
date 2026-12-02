<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use Config\Auth;

class SuperUserSeeder extends Seeder
{
    public function run()
    {
        $config = config(Auth::class);
        $usernameRules = $config->usernameValidationRules['rules'];
        $emailRules = $config->emailValidationRules['rules'];
        $passwordRules = ['required', 'min_length[' . $config->minimumPasswordLength . ']'];
        $username = '';
        $email = '';

        while (true) {
            $username = trim(CLI::prompt('Superuser username', null, $usernameRules));
            $email = strtolower(trim(CLI::prompt('Superuser email', null, $emailRules)));
            $identity = $this->db->table('auth_identities')
                ->where('type', 'email_password')
                ->where('secret', $email)
                ->get()
                ->getRowArray();

            $existingUserId = $identity === null ? null : (int) $identity['user_id'];
            $usernameQuery = $this->db->table('users')->where('username', $username);
            if ($existingUserId !== null) {
                $usernameQuery->where('id !=', $existingUserId);
            }
            if ($usernameQuery->countAllResults() === 0) {
                break;
            }
            CLI::write('That username is already in use. Please choose another.', 'yellow');
        }

        if ($identity !== null && CLI::prompt(
            'An account already uses this email. Update its username, password, and superuser access?',
            ['n', 'y'],
        ) !== 'y') {
            CLI::write('No changes were made.', 'yellow');

            return;
        }

        do {
            $password = CLI::prompt('Superuser password', null, $passwordRules);
            $passwordConfirm = CLI::prompt('Confirm password', null, $passwordRules);
            if ($password !== $passwordConfirm) {
                CLI::write('Passwords do not match. Please try again.', 'yellow');
            }
        } while ($password !== $passwordConfirm);

        $users = new UserModel();
        $this->db->transBegin();

        try {
            if ($identity !== null) {
                $user = $users->findById((int) $identity['user_id']);
                if (! $user instanceof User) {
                    throw new \RuntimeException('The existing super-admin identity has no matching user.');
                }
                $user->fill([
                    'username' => $username,
                    'email' => $email,
                    'password' => $password,
                ]);
                $users->save($user);
                $user->syncGroups('superadmin');
                $user->activate();
            } else {
                $user = new User([
                    'username' => $username,
                    'email' => $email,
                    'password' => $password,
                ]);
                $users->allowEmptyInserts()->save($user);

                $user = $users->findById($users->getInsertID());
                if (! $user instanceof User) {
                    throw new \RuntimeException('Could not create the super-admin user.');
                }
                $user->activate();
                $user->addGroup('superadmin');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        CLI::write('Superuser is ready: ' . $username . ' (' . $email . ')', 'green');
    }
}
