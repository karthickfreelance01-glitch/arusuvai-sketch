<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Dish;
use App\Models\MenuItem;
use App\Models\MessageTemplate;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed   (safe to run again: each part only fills an empty table)
     *
     * - Meal plans, weekly menu, coupons, WhatsApp templates
     * - The admin login from ADMIN_EMAIL / ADMIN_PASSWORD in .env
     */
    public function run(): void
    {
        $this->plans();
        $this->menu();
        $this->coupons();
        $this->templates();
        $this->admin();
    }

    private function plans(): void
    {
        if (Plan::count()) {
            return;
        }
        $saved = storage_path('app/plans.json');
        $plans = File::exists($saved) ? (json_decode(File::get($saved), true) ?: []) : [];
        $plans = $plans ?: config('arusuvai.default_plans', []);
        foreach ($plans as $key => $p) {
            Plan::create(Plan::attributesFromArray($key, $p));
        }
        $this->command?->info('Seeded ' . count($plans) . ' meal plans.');
    }

    private function menu(): void
    {
        if (MenuItem::count()) {
            return;
        }
        $dish = function (string $name, string $img, string $region, string $type = 'veg') {
            return Dish::firstOrCreate(['name' => $name], ['image' => $img, 'region' => $region, 'food_type' => $type, 'active' => true]);
        };

        $dayNo = array_flip(MenuItem::DAYS);
        foreach (config('arusuvai.default_menu', []) as $day => $slots) {
            foreach ($slots as $slot => $m) {
                $type = preg_match('/chicken|fish|egg/i', $m[0]) ? 'nonveg' : 'veg';
                MenuItem::create(['day' => $dayNo[$day], 'slot' => $slot, 'dish_id' => $dish($m[0], $m[1], $m[2], $type)->id, 'is_default' => true, 'sort' => 0]);
            }
        }

        // Extra choices customers can swap to
        $extras = [
            'breakfast' => [['Masala Dosa & Sambar', 'd-dosa.jpg', 'TN'], ['Idli, Sambar & Coconut Chutney', 'd-chutney.jpg', 'TN']],
            'lunch'     => [['Veg Pulao & Raita', 'd-rice.jpg', 'TN'], ['Curd Rice & Pickle', 'd-plainrice.jpg', 'TN'], ['Kerala Meals', 's-rice.jpg', 'KL']],
            'dinner'    => [['Chapati & Veg Kurma', 'd-curry.jpg', 'TN'], ['Dal Fry & Rice', 's-dal.jpg', 'TN']],
        ];
        foreach (MenuItem::DAYS as $no => $day) {
            foreach ($extras as $slot => $list) {
                foreach ($list as $i => $m) {
                    $d = $dish($m[0], $m[1], $m[2]);
                    if (! MenuItem::where(['day' => $no, 'slot' => $slot, 'dish_id' => $d->id])->exists()) {
                        MenuItem::create(['day' => $no, 'slot' => $slot, 'dish_id' => $d->id, 'is_default' => false, 'sort' => $i + 1]);
                    }
                }
            }
        }
        $this->command?->info('Seeded the weekly menu (' . Dish::count() . ' dishes).');
    }

    private function coupons(): void
    {
        if (Coupon::count()) {
            return;
        }
        foreach (config('arusuvai.default_coupons', []) as $code => $c) {
            Coupon::create(['code' => $code, 'type' => $c['type'], 'value' => $c['value'], 'label' => $c['label'], 'active' => true]);
        }
    }

    private function templates(): void
    {
        if (MessageTemplate::count()) {
            return;
        }
        $templates = [
            'Welcome / enquiry reply' => "Hi 👋\n\nThank you for contacting Arusuvai Star Restaurant LLC 🍽️\n\nWe are happy to serve you with our 30 Days Meal Plan – Affordable, Fresh & Homely Food.\n\n📝 Service Registration:\n{book_url}\n\n🔄 Menu Change:\n{change_url}\n\n📖 View Menu:\n{menu_url}\n\n📍 Location: {location}\n📞 Payment & Customer Support: {support}\n🚚 Delivery Enquiries: {delivery}\n\n💳 Note: One month payment should be made in advance at the time of registration.\n\nPlease let us know your preferred meal plan and starting date. We look forward to serving you 😊",
            'Renewal reminder' => "Hi {name} 👋\n\nYour Arusuvai {plan} ends on {date}.\n\nRenew now in one tap 👇\n{book_url}\n\nThank you for eating with us 🍃",
            'Delivery delayed' => "Hi {name},\n\nSorry! Your meal is running about 10 minutes late today 🛵\n\nFor help call {delivery}",
            'Birthday offer' => "Happy Birthday {name}! 🎂🎉\n\nA free payasam is coming with your lunch today, and you get 20% off your next month with code BDAY20.\n\n{book_url}",
            'Payment reminder (cash)' => "Hi {name},\n\nYour {plan} booking {reference} is waiting for payment of {total}.\nPlease pay at our office or call {support}.\n\nThank you!",
        ];
        foreach ($templates as $name => $body) {
            MessageTemplate::create(['name' => $name, 'body' => $body]);
        }
    }

    private function admin(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if (! $email || ! $password) {
            $this->command?->warn('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env, then run php artisan db:seed to create the admin login.');

            return;
        }
        $user = User::where('email', $email)->first();
        if (! $user) {
            User::create(['name' => env('ADMIN_NAME', 'Admin'), 'email' => $email, 'password' => $password, 'is_admin' => true]);
            $this->command?->info("Admin login created: $email");
        } elseif (! $user->is_admin) {
            $user->update(['is_admin' => true]);
        }
    }
}
