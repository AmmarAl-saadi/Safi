<?php

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require_once dirname(__DIR__) . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$user = User::first();
if ($user) {
    $user->email = 'ammar.bzns@outlook.com';
    $user->password = Hash::make('Omar1992$$');
    $user->save();
    echo "Admin updated successfully to: " . $user->email . "\n";
} else {
    User::create([
        'name' => 'Administrator',
        'email' => 'ammar.bzns@outlook.com',
        'password' => Hash::make('Omar1992$$'),
    ]);
    echo "Admin created successfully.\n";
}
