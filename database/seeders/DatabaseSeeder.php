<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Admin::firstOrCreate(
            ['email' => env('ADMIN_SEED_EMAIL', 'admin@example.com')],
            ['name' => env('ADMIN_SEED_NAME', 'Administrator'), 'password' => env('ADMIN_SEED_PASSWORD', 'ChangeMe!2024')]
        );

        if (Event::exists()) {
            return;
        }

        $event = Event::create([
            'platform_name' => 'Lions Club of Gothatuwa New Century Leo',
            'title' => 'Melodies for a Cause – Charity Musical Night',
            'description' => "An unforgettable evening of live music in support of community projects led by the Lions Club of Gothatuwa New Century Leo.\n\nEvery ticket and table booked directly funds our service initiatives.",
            'event_date' => now()->addMonths(2)->toDateString(),
            'start_time' => '18:30',
            'end_time' => '22:30',
            'venue' => 'Grand Ballroom',
            'address' => 'Colombo, Sri Lanka',
            'contact_phone' => '+94 77 000 0000',
            'contact_email' => 'contact@example.com',
            'booking_opens_at' => now()->subDay(),
            'booking_closes_at' => now()->addMonths(2)->subDays(2),
            'currency' => 'LKR',
            'terms' => "1. All bookings are subject to administrator approval.\n2. Tickets are non-transferable once checked in.\n3. Please present your QR ticket at the entrance.",
            'booking_instructions' => "1. Verify your email address.\n2. Choose individual tickets or a full table.\n3. Submit your booking request.\n4. You will receive an email once the committee reviews it.\n5. Complete payment as instructed in the approval email.",
            'max_tickets_per_customer' => 10,
            'bookings_enabled' => true,
        ]);

        $event->ticketCategories()->createMany([
            ['name' => 'Regular', 'description' => 'General admission seating', 'price' => 3000, 'quantity' => 200, 'sort_order' => 1],
            ['name' => 'VIP', 'description' => 'Premium seating near the stage', 'price' => 6000, 'quantity' => 80, 'sort_order' => 2],
            ['name' => 'VVIP', 'description' => 'Front-row seating with refreshments', 'price' => 10000, 'quantity' => 30, 'sort_order' => 3],
        ]);

        $this->seedSeatingPlan($event);
    }

    private function seedSeatingPlan(Event $event): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        [$w, $h] = [1200, 800];
        $img = imagecreatetruecolor($w, $h);
        $navy = imagecolorallocate($img, 14, 24, 52);
        $floor = imagecolorallocate($img, 24, 38, 78);
        $gold = imagecolorallocate($img, 201, 162, 74);
        imagefilledrectangle($img, 0, 0, $w, $h, $navy);
        imagefilledrectangle($img, 30, 30, $w - 30, $h - 30, $floor);
        imagefilledrectangle($img, 300, 40, 900, 130, $gold);
        imagestring($img, 5, 565, 80, 'S T A G E', $navy);
        imagerectangle($img, 30, 30, $w - 30, $h - 30, $gold);
        imagestring($img, 4, 540, $h - 60, 'ENTRANCE', $gold);

        Storage::disk('public')->makeDirectory('seating-plans');
        $path = 'seating-plans/sample-plan.png';
        imagepng($img, Storage::disk('public')->path($path));
        imagedestroy($img);

        $plan = $event->seatingPlans()->create(['name' => 'Main Hall', 'image_path' => $path, 'image_width' => $w, 'image_height' => $h]);

        $n = 1;
        foreach ([22, 38, 54, 70] as $y) {
            foreach ([12, 28, 44, 60, 76] as $x) {
                $vip = $y <= 38;
                $event->tables()->create([
                    'seating_plan_id' => $plan->id,
                    'name' => 'T' . str_pad((string) $n++, 2, '0', STR_PAD_LEFT),
                    'capacity' => 10,
                    'price' => $vip ? 80000 : 50000,
                    'x_percent' => $x,
                    'y_percent' => $y,
                    'width_percent' => 8,
                    'height_percent' => 12,
                    'shape' => $vip ? 'circle' : 'rectangle',
                ]);
            }
        }
    }
}
