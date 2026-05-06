<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Seed starter partner organizations for local prototype data.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        collect([
            [
                'name' => 'Gymnasium Am Löhrtor',
                'type' => 'school',
                'address' => 'Oranienstrasse 27, 57072 Siegen',
                'location' => 'Siegen',
                'contact_person_name' => 'Dr. Anna Weber',
                'contact_person_email' => 'anna.weber@example.org',
                'contact_person_phone' => '+49 271 000001',
                'phone' => '+49 271 000010',
                'email' => 'info@gymnasium-loehrtor.example.org',
            ],
            [
                'name' => 'Universität Siegen',
                'type' => 'university',
                'address' => 'Adolf-Reichwein-Strasse 2, 57076 Siegen',
                'location' => 'Siegen',
                'contact_person_name' => 'Prof. Markus Klein',
                'contact_person_email' => 'markus.klein@example.org',
                'contact_person_phone' => '+49 271 000002',
                'phone' => '+49 271 000020',
                'email' => 'transfer@uni-siegen.example.org',
            ],
            [
                'name' => 'Mittelstand Digital Werkstatt GmbH',
                'type' => 'company',
                'address' => 'Industriestrasse 12, 57223 Kreuztal',
                'location' => 'Kreuztal',
                'contact_person_name' => 'Sarah Hoffmann',
                'contact_person_email' => 'sarah.hoffmann@example.com',
                'contact_person_phone' => '+49 2732 000003',
                'phone' => '+49 2732 000030',
                'email' => 'kontakt@digital-werkstatt.example.com',
            ],
            [
                'name' => 'Jugendzentrum BlueBox Siegen',
                'type' => 'community',
                'address' => 'Sandstrasse 54, 57072 Siegen',
                'location' => 'Siegen',
                'contact_person_name' => 'Nina Schneider',
                'contact_person_email' => 'nina.schneider@example.org',
                'contact_person_phone' => '+49 271 000004',
                'phone' => '+49 271 000040',
                'email' => 'team@bluebox-siegen.example.org',
            ],
        ])->each(fn (array $organization) => Organization::updateOrCreate([
            'name' => $organization['name'],
        ], [
            ...$organization,
            'created_by' => $creatorId,
        ]));
    }
}
