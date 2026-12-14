<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The printed "30 Days Monthly Mess Menu" (A5 flyer): 25 breakfast, 20 lunch and 20 dinner
 * varieties, shown on the public /mess-menu page in the same order as the flyer.
 * Safe to run after database/sql/arusuvai_mess_menu_page.sql: it skips what already exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mess_menu_items')) {
            Schema::create('mess_menu_items', function (Blueprint $table) {
                $table->id();
                $table->string('slot', 20);                      // breakfast / lunch / dinner
                $table->string('name', 150);
                $table->string('food_type', 10)->default('veg'); // veg / nonveg
                $table->string('region', 10)->default('TN');     // TN / KL
                $table->unsignedSmallInteger('sort')->default(0); // number on the menu card
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->index(['slot', 'sort']);
            });
        }

        if (DB::table('mess_menu_items')->count() === 0) {
            $now = now();
            DB::table('mess_menu_items')->insert(array_map(fn ($r) => [
                'slot' => $r[0], 'sort' => $r[1], 'name' => $r[2], 'food_type' => $r[3], 'region' => $r[4],
                'active' => true, 'created_at' => $now, 'updated_at' => $now,
            ], $this->items()));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mess_menu_items');
    }

    private function items(): array
    {
        return [
            ['breakfast', 1, 'Dosa + Sambar + Chutney', 'veg', 'TN'],
            ['breakfast', 2, 'Masala Dosa + Sambar', 'veg', 'TN'],
            ['breakfast', 3, 'Upma + Kadala Curry', 'veg', 'KL'],
            ['breakfast', 4, 'Pongal + Vada + Sambar', 'veg', 'TN'],
            ['breakfast', 5, 'Poori + Bhaji', 'veg', 'TN'],
            ['breakfast', 6, 'Chola Poori + Channa Masala', 'veg', 'TN'],
            ['breakfast', 7, 'Idli + Sambar + Mint Chutney', 'veg', 'TN'],
            ['breakfast', 8, 'Podi Idli + Sambar + Chutney', 'veg', 'TN'],
            ['breakfast', 9, 'Uthappam + Sambar + Chutney', 'veg', 'TN'],
            ['breakfast', 10, 'Idli + Sambar + White Chutney', 'veg', 'TN'],
            ['breakfast', 11, 'Chapathi + Veg Kurma', 'veg', 'TN'],
            ['breakfast', 12, 'Ragi Koozh', 'veg', 'TN'],
            ['breakfast', 13, 'Kambu Koozh', 'veg', 'TN'],
            ['breakfast', 14, 'Parotta + Green Peas Curry', 'veg', 'KL'],
            ['breakfast', 15, 'Wheat Dosa + Tomato Chutney', 'veg', 'TN'],
            ['breakfast', 16, 'Chapathi + Thakkali Thokku', 'veg', 'TN'],
            ['breakfast', 17, 'Veg Sandwich', 'veg', 'TN'],
            ['breakfast', 18, 'Chicken Sandwich', 'nonveg', 'TN'],
            ['breakfast', 19, 'Egg Sandwich', 'nonveg', 'TN'],
            ['breakfast', 20, 'Puttu + Kadala Curry', 'veg', 'KL'],
            ['breakfast', 21, 'Puttu + Cherupayar Curry', 'veg', 'KL'],
            ['breakfast', 22, 'Idiyappam + Chicken Stew', 'nonveg', 'KL'],
            ['breakfast', 23, 'Appam + Egg Roast', 'nonveg', 'KL'],
            ['breakfast', 24, 'Appam + Veg Stew', 'veg', 'KL'],
            ['breakfast', 25, 'Kappa + Chammanthi', 'veg', 'KL'],
            ['lunch', 1, 'Basic Veg Meals', 'veg', 'TN'],
            ['lunch', 2, 'Basic Non-Veg Meals', 'nonveg', 'TN'],
            ['lunch', 3, 'Tomato Rice + Sambar + Potato Fry', 'veg', 'TN'],
            ['lunch', 4, 'Curd Rice + Veg Side Dish', 'veg', 'TN'],
            ['lunch', 5, 'Tamarind Rice + Veg Side Dish', 'veg', 'TN'],
            ['lunch', 6, 'Veg Biryani + Raita + Pickle', 'veg', 'TN'],
            ['lunch', 7, 'Egg Biryani + Raita + Papadam', 'nonveg', 'TN'],
            ['lunch', 8, 'Chicken Biryani + Raita + Sweet + Gravy', 'nonveg', 'TN'],
            ['lunch', 9, 'Thalapakatti Chicken Biryani', 'nonveg', 'TN'],
            ['lunch', 10, 'Fish Biryani + Raita + Pickle', 'nonveg', 'TN'],
            ['lunch', 11, 'Motta Veg Meals', 'veg', 'KL'],
            ['lunch', 12, 'Motta Non-Veg Meals', 'nonveg', 'KL'],
            ['lunch', 13, 'Thalassery Chicken Biryani', 'nonveg', 'KL'],
            ['lunch', 14, 'Ghee Rice + Chicken Curry', 'nonveg', 'KL'],
            ['lunch', 15, 'Kappa + Meen Curry', 'nonveg', 'KL'],
            ['lunch', 16, 'Kerala Chicken Biryani', 'nonveg', 'KL'],
            ['lunch', 17, 'Chatti Choru', 'veg', 'KL'],
            ['lunch', 18, 'Lemon Rice + Pickle + Papadam', 'veg', 'TN'],
            ['lunch', 19, 'Vegetable Fried Rice + Gobi Manchurian', 'veg', 'TN'],
            ['lunch', 20, 'Chicken Fried Rice + Gravy', 'nonveg', 'TN'],
            ['dinner', 1, 'Idli + Meen Kulambu', 'nonveg', 'TN'],
            ['dinner', 2, 'Idli + Sambar + Mint Chutney', 'veg', 'TN'],
            ['dinner', 3, 'Onion Dosa + Sambar + Chutney', 'veg', 'TN'],
            ['dinner', 4, 'Curry Dosa + Chicken Curry', 'nonveg', 'TN'],
            ['dinner', 5, 'Chapathi (Veg)', 'veg', 'TN'],
            ['dinner', 6, 'Chapathi (Non-Veg)', 'nonveg', 'TN'],
            ['dinner', 7, 'Chapathi + Veg Kurma', 'veg', 'TN'],
            ['dinner', 8, 'Chapathi + Egg Curry', 'nonveg', 'TN'],
            ['dinner', 9, 'Parotta (Veg)', 'veg', 'KL'],
            ['dinner', 10, 'Parotta (Non-Veg)', 'nonveg', 'KL'],
            ['dinner', 11, 'Idiyappam + Green Peas Curry', 'veg', 'KL'],
            ['dinner', 12, 'Kothu Parotta + Chicken Curry', 'nonveg', 'TN'],
            ['dinner', 13, 'Puttu + Payar + Papadam', 'veg', 'KL'],
            ['dinner', 14, 'Basic Meals', 'veg', 'TN'],
            ['dinner', 15, 'Chicken Biryani', 'nonveg', 'TN'],
            ['dinner', 16, 'Ghee Rice + Chicken Curry', 'nonveg', 'KL'],
            ['dinner', 17, 'Beef Biryani', 'nonveg', 'TN'],
            ['dinner', 18, 'Appam + Chicken Stew', 'nonveg', 'KL'],
            ['dinner', 19, 'Dosa + Egg Curry', 'nonveg', 'TN'],
            ['dinner', 20, 'Wheat Parotta + Veg Kurma', 'veg', 'KL'],
        ];
    }
};
