<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bloodlink:make-admin {email : Email of an existing account}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No account found with the email {$email}. Register it first, then run this again.");

        return 1;
    }

    if ($user->role === 'admin') {
        $this->info("{$user->name} ({$email}) is already an administrator.");

        return 0;
    }

    $user->update(['role' => 'admin']);

    $this->info("{$user->name} ({$email}) is now an administrator.");

    return 0;
})->purpose('Give an existing account the administrator role');
