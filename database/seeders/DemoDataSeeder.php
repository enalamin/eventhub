<?php

namespace Database\Seeders;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Optional sample data so the application looks alive right after install.
 * Every account created here uses the password "password".
 *
 * Run with: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $organisations = collect([
            ['name' => 'Brightwave Events', 'industry' => 'Event Management', 'website' => 'https://brightwave.events'],
            ['name' => 'Northstar Conferences', 'industry' => 'Hospitality', 'website' => 'https://northstar.events'],
            ['name' => 'Summit Live', 'industry' => 'Media & Entertainment', 'website' => 'https://summitlive.io'],
            ['name' => 'Harbour & Pine Weddings', 'industry' => 'Hospitality', 'website' => 'https://harbourpine.co'],
        ])->map(fn (array $data) => Organisation::query()->firstOrCreate(
            ['slug' => Str::slug($data['name'])],
            $data + ['slug' => Str::slug($data['name'])],
        ));

        $people = [
            // Platform administrators (the super admin is created by SuperAdminSeeder)
            ['admin@eventhub.test', 'Priya Nair', 'admin', 0, '+1 (415) 555-0142'],
            ['admin@northstar.events', 'Daniel Reyes', 'admin', 1, '+1 (415) 555-0188'],

            // Organisers
            ['organiser@eventhub.test', 'Amara Okafor', 'organiser', 0, '+1 (415) 555-0110'],
            ['jonas.lindqvist@brightwave.events', 'Jonas Lindqvist', 'organiser', 0, '+1 (415) 555-0137'],
            ['organiser@northstar.events', 'Hannah Weiss', 'organiser', 1, '+1 (212) 555-0163'],
            ['organiser@summitlive.io', 'Diego Fuentes', 'organiser', 2, '+1 (305) 555-0175'],
            ['organiser@harbourpine.co', 'Mei Tanaka', 'organiser', 3, '+1 (206) 555-0199'],

            // Customers for Brightwave Events
            ['customer@eventhub.test', 'Ethan Carter', 'customer', 0, '+1 (415) 555-0121'],
            ['sofia.rossi@example.com', 'Sofia Rossi', 'customer', 0, '+1 (415) 555-0122'],
            ['liam.oneill@example.com', "Liam O'Neill", 'customer', 0, '+1 (415) 555-0123'],
            ['zara.ahmed@example.com', 'Zara Ahmed', 'customer', 0, '+1 (415) 555-0124'],
            ['noah.kim@example.com', 'Noah Kim', 'customer', 0, '+1 (415) 555-0125'],
            ['isabella.garcia@example.com', 'Isabella Garcia', 'customer', 0, '+1 (415) 555-0126'],
            ['oliver.smith@example.com', 'Oliver Smith', 'customer', 0, '+1 (415) 555-0127'],
            ['chloe.dubois@example.com', 'Chloé Dubois', 'customer', 0, '+1 (415) 555-0128'],
            ['mason.brooks@example.com', 'Mason Brooks', 'customer', 0, '+1 (415) 555-0129'],
            ['aisha.bello@example.com', 'Aisha Bello', 'customer', 0, '+1 (415) 555-0130'],
            ['lucas.meyer@example.com', 'Lucas Meyer', 'customer', 0, '+1 (415) 555-0131'],
            ['emma.wilson@example.com', 'Emma Wilson', 'customer', 0, '+1 (415) 555-0132'],
            ['ethan.carter2@example.com', 'Ethan Carter', 'customer', 0, '+1 (415) 555-0133'],
            ['grace.lin@example.com', 'Grace Lin', 'customer', 0, '+1 (415) 555-0134'],

            // Customers for Northstar Conferences
            ['liam.chen@northstar.events', 'Liam Chen', 'customer', 1, '+1 (212) 555-0201'],
            ['mia.andersen@example.com', 'Mia Andersen', 'customer', 1, '+1 (212) 555-0202'],
            ['harper.lopez@example.com', 'Harper Lopez', 'customer', 1, '+1 (212) 555-0203'],
            ['benjamin.wright@example.com', 'Benjamin Wright', 'customer', 1, '+1 (212) 555-0204'],
            ['amelia.scott@example.com', 'Amelia Scott', 'customer', 1, '+1 (212) 555-0205'],
            ['henry.adams@example.com', 'Henry Adams', 'customer', 1, '+1 (212) 555-0206'],
            ['luna.patel@example.com', 'Luna Patel', 'customer', 1, '+1 (212) 555-0207'],
            ['jack.murphy@example.com', 'Jack Murphy', 'customer', 1, '+1 (212) 555-0208'],
            ['ella.nguyen@example.com', 'Ella Nguyen', 'customer', 1, '+1 (212) 555-0209'],
            ['logan.perez@example.com', 'Logan Perez', 'customer', 1, '+1 (212) 555-0210'],
            ['scarlett.cox@example.com', 'Scarlett Cox', 'customer', 1, '+1 (212) 555-0211'],
            ['ryan.foster@example.com', 'Ryan Foster', 'customer', 1, '+1 (212) 555-0212'],

            // Customers for Summit Live
            ['customer@summitlive.io', 'Aria Thompson', 'customer', 2, '+1 (305) 555-0301'],
            ['leo.petrov@example.com', 'Leo Petrov', 'customer', 2, '+1 (305) 555-0302'],
            ['nora.ibrahim@example.com', 'Nora Ibrahim', 'customer', 2, '+1 (305) 555-0303'],
            ['carter.hughes@example.com', 'Carter Hughes', 'customer', 2, '+1 (305) 555-0304'],
            ['violet.reid@example.com', 'Violet Reid', 'customer', 2, '+1 (305) 555-0305'],
            ['wyatt.barnes@example.com', 'Wyatt Barnes', 'customer', 2, '+1 (305) 555-0306'],
            ['hazel.price@example.com', 'Hazel Price', 'customer', 2, '+1 (305) 555-0307'],
            ['julian.ortiz@example.com', 'Julian Ortiz', 'customer', 2, '+1 (305) 555-0308'],
            ['willow.brooks@example.com', 'Willow Brooks', 'customer', 2, '+1 (305) 555-0309'],

            // Customers for Harbour & Pine Weddings
            ['customer@harbourpine.co', 'Clara Jensen', 'customer', 3, '+1 (206) 555-0401'],
            ['theo.walsh@example.com', 'Theo Walsh', 'customer', 3, '+1 (206) 555-0402'],
            ['ivy.morgan@example.com', 'Ivy Morgan', 'customer', 3, '+1 (206) 555-0403'],
            ['felix.hart@example.com', 'Felix Hart', 'customer', 3, '+1 (206) 555-0404'],
            ['ruby.collins@example.com', 'Ruby Collins', 'customer', 3, '+1 (206) 555-0405'],
            ['milo.ward@example.com', 'Milo Ward', 'customer', 3, '+1 (206) 555-0406'],
        ];

        foreach ($people as [$email, $name, $role, $organisationIndex, $phone]) {
            $user = User::query()->firstOrNew(['email' => $email]);

            if ($user->exists) {
                continue;
            }

            $user->forceFill([
                'name' => $name,
                'password' => 'password', // hashed by the "hashed" cast
                'role' => $role,
                'status' => 'active',
                'phone' => $phone,
                'organisation_id' => $organisations[$organisationIndex]->id,
                'email_verified_at' => now(),
            ])->save();
        }

        // A few suspended accounts so the status states are visible.
        User::query()->where('email', 'wyatt.barnes@example.com')->update(['status' => 'suspended']);
        User::query()->where('email', 'oliver.smith@example.com')->update(['status' => 'suspended']);
        User::query()->where('email', 'willow.brooks@example.com')->update(['status' => 'suspended']);

        $this->call(DemoEventSeeder::class);
    }
}
