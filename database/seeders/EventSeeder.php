<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    /**
     * Sample events for every category, each with its own ticket types.
     * Dates are relative to today so the catalogue always looks current.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        // [title, category, location, days from now, start time, description, [type => [price, quota]]]
        $events = [
            ['Kathmandu Art & Craft Exhibition', 'exhibitions', 'Nepal Art Council, Babarmahal, Kathmandu', 12, '10:00',
                'A week-long showcase of paintings, sculpture, thangka and handmade crafts by more than 80 Nepali artists. Meet the makers, join live demonstrations and take home original work.',
                ['General' => [200, 600], 'Student' => [100, 300]]],
            ['Nepal Tech & Innovation Expo', 'exhibitions', 'Bhrikutimandap Exhibition Hall, Kathmandu', 34, '09:30',
                'Startups, universities and technology companies present their latest products. Includes talks on AI, fintech and e-governance, plus a hiring zone for fresh graduates.',
                ['Visitor Pass' => [300, 2000], 'Conference Pass' => [1500, 400]]],

            ['Folk Rock Night Kathmandu', 'concerts', 'Dasharath Rangasala, Tripureshwor, Kathmandu', 20, '17:00',
                'An evening of Nepali folk-rock classics performed by a ten-piece live band with a full stage production.',
                ['General' => [1000, 8000], 'Fan Pit' => [2500, 1500], 'VIP' => [5000, 300]]],
            ['Acoustic Night in Thamel', 'concerts', 'Thamel Live House, Kathmandu', 8, '19:00',
                'An intimate acoustic set in a small venue. Limited seats, so the room stays close to the stage.',
                ['Standing' => [1500, 400], 'Table Seat' => [3500, 80]]],
            ['Pokhara Unplugged', 'concerts', 'Pokhara Rangasala, Pokhara', 48, '16:30',
                'Lakeside city, open sky and six acts across pop, rock and indie. Gates open two hours before the first set.',
                ['General' => [800, 5000], 'VIP' => [3000, 500]]],

            ['Pokhara Street Festival', 'festivals', 'Lakeside, Pokhara', 17, '11:00',
                'The Lakeside road closes to traffic for food stalls, cultural parades, street music and boat races. The pass includes entry to the evening stage shows.',
                ['Day Pass' => [0, 3000], 'Stage Zone Pass' => [500, 1200]]],
            ['Himalayan Food & Culture Festival', 'festivals', 'Tundikhel, Kathmandu', 41, '12:00',
                'Taste dishes from all seven provinces, watch traditional dance from more than twenty communities and shop a handicraft market.',
                ['General' => [250, 6000], 'Tasting Pass' => [1200, 800]]],

            ['Nepali Comedy Premiere Night', 'movies', 'City Cinemas, Sundhara, Kathmandu', 5, '18:15',
                'First-day premiere screening of a new Nepali comedy, with cast members attending the evening show.',
                ['Regular' => [450, 180], 'Premium' => [700, 60], 'Recliner' => [1200, 24]]],
            ['Kathmandu International Mountain Film Night', 'movies', 'Rastriya Sabha Griha, Kathmandu', 27, '17:30',
                'A curated evening of award-winning mountain and adventure documentaries, followed by a question and answer session with the filmmakers.',
                ['General' => [300, 500], 'Student' => [150, 200]]],

            ['Kids Carnival Kathmandu', 'kids', 'Bhrikutimandap Fun Park, Kathmandu', 10, '10:30',
                'Rides, a magic show, puppet theatre, face painting and a science corner. Suitable for children aged 3 to 12. Each child must be accompanied by an adult.',
                ['Child' => [400, 1500], 'Adult' => [200, 1500], 'Family (2+2)' => [1000, 300]]],
            ['Little Scientists Workshop', 'kids', 'Nepal Academy of Science and Technology, Lalitpur', 23, '11:00',
                'Hands-on experiments for children aged 8 to 14: build a volcano, a simple circuit and a water rocket. All materials are provided.',
                ['Child' => [600, 120]]],

            ['Kathmandu Countdown Party', 'party', 'Durbar Marg Banquet Hall, Kathmandu', 30, '20:00',
                'Dance into the night with three DJs, a live band and a buffet dinner. Dress code: smart casual.',
                ['Single' => [3500, 600], 'Couple' => [6000, 300], 'VIP Table (6)' => [30000, 20]]],
            ['Thamel Rooftop Sundowner', 'party', 'Skyline Rooftop, Thamel, Kathmandu', 6, '17:00',
                'Sunset house music on the rooftop with a welcome drink included. Entry is restricted to guests aged 18 and over.',
                ['Entry' => [1200, 250]]],

            ['Nepal vs UAE — One Day Cricket', 'sports', 'TU International Cricket Ground, Kirtipur', 15, '09:15',
                'Cheer for the Rhinos in a one-day match at Kirtipur. Gates open at 7:30 AM. Outside food is not allowed.',
                ['Grass Bank' => [300, 9000], 'Pavilion' => [1000, 2500], 'VIP' => [3000, 300]]],
            ['Kathmandu Marathon', 'sports', 'Start: Dasharath Rangasala, Kathmandu', 55, '06:00',
                'Full marathon, half marathon and a 5 km fun run through the heart of the city. Entry includes a race bib, finisher medal and T-shirt.',
                ['5 km Fun Run' => [500, 3000], 'Half Marathon' => [1500, 1500], 'Full Marathon' => [2500, 600]]],
        ];

        foreach ($events as [$title, $category, $location, $days, $time, $description, $types]) {
            $event = Event::create([
                'title'           => $title,
                // Set here because seeders run with model events switched off.
                'slug'            => Str::slug($title) . '-' . Str::lower(Str::random(6)),
                'category'        => $category,
                'description'     => $description,
                'location'        => $location,
                'event_date'      => now()->addDays($days)->setTimeFromTimeString($time),
                'price'           => 0,
                'quota'           => 0,
                'available_quota' => 0,
                'created_by'      => $admin->id,
            ]);

            foreach ($types as $name => [$price, $quota]) {
                $event->ticketTypes()->create([
                    'name'            => $name,
                    'price'           => $price,
                    'quota'           => $quota,
                    'available_quota' => $quota,
                ]);
            }

            $event->syncTotals();
        }
    }
}
