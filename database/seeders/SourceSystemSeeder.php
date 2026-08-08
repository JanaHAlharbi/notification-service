<?php

namespace Database\Seeders;

use App\Models\SourceSystem;
use Illuminate\Database\Seeder;

/**
 * Registers the mock source systems used throughout local dev and the
 * demo (Section 6). Plaintext keys come from .env - only their hashes are
 * ever stored, matching R-1.
 */
class SourceSystemSeeder extends Seeder
{
    public function run(): void
    {
        $systems = [
            [
                'name' => 'Mock Project Management System',
                'slug' => 'mock-pm-system',
                'key' => env('PM_SYSTEM_API_KEY', 'mock-pm-system-key-local-dev-only'),
            ],
            [
                'name' => 'Mock CRM System',
                'slug' => 'mock-crm-system',
                'key' => env('CRM_SYSTEM_API_KEY', 'mock-crm-system-key-local-dev-only'),
            ],
        ];

        foreach ($systems as $system) {
            SourceSystem::updateOrCreate(
                ['slug' => $system['slug']],
                [
                    'name' => $system['name'],
                    'api_key_hash' => SourceSystem::hashKey($system['key']),
                    'active' => true,
                ]
            );
        }

        $this->command?->info('Seeded mock source systems: mock-pm-system, mock-crm-system');
    }
}
