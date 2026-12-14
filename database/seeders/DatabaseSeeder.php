<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Platform;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Sample data for the local installation. Passwords are generated per user
     * and printed once; set your own with "Ξέχασα τον κωδικό" if needed.
     */
    public function run(): void
    {
        Platform::firstOrCreate(['name' => 'DUA'], ['is_active' => true]);

        foreach (['Bug', 'Αίτημα λειτουργίας', 'Βοήθεια'] as $name) {
            Category::firstOrCreate(['name' => $name], ['is_active' => true]);
        }

        $developers = Team::firstOrCreate(['name' => 'Developers']);
        $systems = Team::firstOrCreate(['name' => 'Systems']);

        $people = [
            ['s.karagiannis@egov.demokritos.gr', UserRole::Admin, []],
            ['g.iordanidis@egov.demokritos.gr', UserRole::Developer, [$developers]],
            ['v.diakoumakos@egov.demokritos.gr', UserRole::Developer, [$developers]],
            ['l.manousos@egov.demokritos.gr', UserRole::User, [$systems]],
        ];

        foreach ($people as [$email, $role, $teams]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $password = Str::password(16);
            $user = User::create([
                'name' => explode('@', $email)[0],
                'email' => $email,
                'password' => $password,
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->teams()->sync(collect($teams)->pluck('id'));

            $this->command?->warn("{$email} ({$role->label()}) κωδικός: {$password}");
        }
    }
}
