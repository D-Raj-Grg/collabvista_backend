<?php

namespace Database\Seeders;

use App\Models\ResolutionTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;

class ResolutionTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first admin user, or create a system user
        $admin = User::where('user_type', 'ADMIN')->first();

        if (!$admin) {
            $this->command->warn('No admin user found. Templates will be created with user_id 1.');
            $createdBy = 1;
        } else {
            $createdBy = $admin->id;
        }

        $templates = [
            [
                'name'               => 'Partial Delivery - 60/40 Split',
                'description'        => 'Creator delivered partial work with acceptable quality',
                'resolution_type'    => 'SPLIT',
                'creator_percentage' => 60.00,
                'brand_percentage'   => 40.00,
                'notes_template'     => 'After reviewing the evidence, the creator made a good-faith effort but failed to complete all deliverables. The work submitted has value for the brand. A 60/40 split fairly compensates the creator for work done while refunding the brand for incomplete items.',
                'dispute_category'   => 'INCOMPLETE_DELIVERY',
                'created_by'         => $createdBy,
            ],
            [
                'name'               => 'Quality Issues - 70/30 Split',
                'description'        => 'All deliverables submitted but quality below expectations',
                'resolution_type'    => 'SPLIT',
                'creator_percentage' => 70.00,
                'brand_percentage'   => 30.00,
                'notes_template'     => 'The creator delivered all required items, but quality standards were not fully met. The deliverables have some value despite quality concerns. A 70/30 split recognizes the effort made while compensating the brand for quality issues.',
                'dispute_category'   => 'QUALITY_ISSUE',
                'created_by'         => $createdBy,
            ],
            [
                'name'               => 'Missed Deadline - Equal Split',
                'description'        => 'Work completed but significantly late',
                'resolution_type'    => 'SPLIT',
                'creator_percentage' => 50.00,
                'brand_percentage'   => 50.00,
                'notes_template'     => 'The deliverables were completed but submitted significantly past the agreed deadline, causing inconvenience to the brand. A 50/50 split reflects shared responsibility - creator receives payment for work done, brand receives partial refund for missed timeline.',
                'dispute_category'   => 'MISSED_DEADLINE',
                'created_by'         => $createdBy,
            ],
            [
                'name'               => 'Full Creator Win',
                'description'        => 'Creator fully delivered, brand complaint unfounded',
                'resolution_type'    => 'CREATOR_WIN',
                'creator_percentage' => null,
                'brand_percentage'   => null,
                'notes_template'     => 'After careful review of all evidence, the creator has fully delivered according to the agreed terms. The deliverables meet quality standards and align with the brief. The brand\'s complaint is not supported by evidence. Full payment to creator is warranted.',
                'dispute_category'   => null,
                'created_by'         => $createdBy,
            ],
            [
                'name'               => 'Full Brand Refund',
                'description'        => 'Creator failed to deliver or work is unusable',
                'resolution_type'    => 'BRAND_WIN',
                'creator_percentage' => null,
                'brand_percentage'   => null,
                'notes_template'     => 'The creator has failed to deliver usable work that meets the agreed specifications. The deliverables submitted do not provide value to the brand and do not align with the brief. Full refund to the brand is justified.',
                'dispute_category'   => null,
                'created_by'         => $createdBy,
            ],
            [
                'name'               => 'Scope Change - 80/20 Split',
                'description'        => 'Brand changed requirements mid-project',
                'resolution_type'    => 'SPLIT',
                'creator_percentage' => 80.00,
                'brand_percentage'   => 20.00,
                'notes_template'     => 'Evidence shows the brand significantly changed project requirements after the collaboration began without adjusting compensation. The creator delivered according to the original brief. An 80/20 split recognizes the creator\'s work while providing minimal refund to the brand.',
                'dispute_category'   => 'SCOPE_CHANGE',
                'created_by'         => $createdBy,
            ],
        ];

        foreach ($templates as $template) {
            ResolutionTemplate::updateOrCreate(
                ['name' => $template['name']],
                $template
            );
        }

        $this->command->info('✅ Successfully seeded ' . count($templates) . ' resolution templates.');
    }
}
