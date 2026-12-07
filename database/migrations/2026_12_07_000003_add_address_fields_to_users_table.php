<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp', 20)->nullable()->after('phone');
            $table->date('birthday')->nullable()->after('whatsapp');
            $table->string('room_no', 50)->nullable()->after('birthday');
            $table->string('building', 190)->nullable()->after('room_no');
            $table->string('area', 190)->nullable()->after('building');
            $table->string('morning_location', 190)->nullable()->after('area');
            $table->string('dinner_location', 190)->nullable()->after('morning_location');
            $table->string('sunday_location', 190)->nullable()->after('dinner_location');
            $table->json('food_prefs')->nullable()->after('sunday_location');
            $table->json('notify_prefs')->nullable()->after('food_prefs');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp', 'birthday', 'room_no', 'building', 'area', 'morning_location', 'dinner_location', 'sunday_location', 'food_prefs', 'notify_prefs']);
        });
    }
};
