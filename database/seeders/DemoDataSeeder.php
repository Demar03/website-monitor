<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Website;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create demo clients
        $client1 = Client::create([
            'email' => 'john@example.com',
            'name' => 'John Doe',
            'is_active' => true,
        ]);

        $client2 = Client::create([
            'email' => 'jane@company.com',
            'name' => 'Jane Smith',
            'is_active' => true,
        ]);

        $client3 = Client::create([
            'email' => 'admin@startup.io',
            'name' => 'Admin User',
            'is_active' => true,
        ]);

        // Create demo websites for client 1
        Website::create([
            'client_id' => $client1->id,
            'url' => 'google.com',
            'name' => 'Google',
            'is_active' => true,
            'status' => 'unknown',
        ]);

        Website::create([
            'client_id' => $client1->id,
            'url' => 'github.com',
            'name' => 'GitHub',
            'is_active' => true,
            'status' => 'unknown',
        ]);

        // Create demo websites for client 2
        Website::create([
            'client_id' => $client2->id,
            'url' => 'stackoverflow.com',
            'name' => 'Stack Overflow',
            'is_active' => true,
            'status' => 'unknown',
        ]);

        Website::create([
            'client_id' => $client2->id,
            'url' => 'laravel.com',
            'name' => 'Laravel',
            'is_active' => true,
            'status' => 'unknown',
        ]);

        Website::create([
            'client_id' => $client2->id,
            'url' => 'vuejs.org',
            'name' => 'Vue.js',
            'is_active' => true,
            'status' => 'unknown',
        ]);

        // Create demo websites for client 3
        Website::create([
            'client_id' => $client3->id,
            'url' => 'nonexistentsite12345.com',
            'name' => 'Non-existent Site (for testing down status)',
            'is_active' => true,
            'status' => 'unknown',
        ]);

        Website::create([
            'client_id' => $client3->id,
            'url' => 'httpstat.us/500',
            'name' => 'HTTP 500 Test',
            'is_active' => true,
            'status' => 'unknown',
        ]);
    }
}
