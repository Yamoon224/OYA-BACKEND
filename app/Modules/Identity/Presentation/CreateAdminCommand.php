<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation;

use App\Modules\Identity\Application\Accounts;
use App\Modules\Identity\Contracts\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** First administrator of an installation: the others are invited from the backoffice. */
final class CreateAdminCommand extends Command
{
    protected $signature = 'users:create-admin {email} {name}';

    protected $description = 'Create an administrator and e-mail them a link to choose a password';

    public function handle(Accounts $accounts): int
    {
        $validator = Validator::make(
            ['email' => $this->argument('email'), 'name' => $this->argument('name')],
            ['email' => ['required', 'email', 'max:255', 'unique:users,email'], 'name' => ['required', 'string', 'max:120']],
        );

        if ($validator->fails()) {
            $this->error(implode(' ', $validator->errors()->all()));

            return self::FAILURE;
        }

        /** @var array{email: string, name: string} $data */
        $data = $validator->validated();
        $accounts->createStaff($data['name'], $data['email'], Role::Admin, []);
        $this->info("Administrateur créé. Un lien de choix du mot de passe a été envoyé à {$data['email']}.");

        return self::SUCCESS;
    }
}
