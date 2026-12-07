<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dishes (the kitchen's list of meals)
        Schema::create('dishes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('image', 190)->nullable();       // file in public/assets/img or public/uploads/dishes
            $table->string('region', 10)->default('TN');    // TN = Tamil Nadu, KL = Kerala
            $table->string('food_type', 10)->default('veg'); // veg / nonveg
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Weekly menu: which dishes are served on which day and meal slot
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day');              // 1 = Monday … 7 = Sunday (ISO)
            $table->string('slot', 20);                      // breakfast / lunch / dinner
            $table->foreignId('dish_id')->constrained('dishes')->cascadeOnDelete();
            $table->boolean('is_default')->default(false);   // shown first and served unless changed
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['day', 'slot']);
        });

        // Subscriptions (one 30-day booking)
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name', 60);
            $table->unsignedTinyInteger('meals');
            $table->json('meal_slots')->nullable();          // ["breakfast","lunch"]
            $table->string('schedule', 10);                  // mon-sun / mon-sat
            $table->string('cuisine', 10)->nullable();
            $table->string('food_type', 10)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('room_no', 50)->nullable();
            $table->string('building', 190)->nullable();
            $table->string('area', 190)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('discount')->default(0);
            $table->string('coupon_code', 30)->nullable();
            $table->unsignedInteger('total');
            $table->unsignedInteger('early_stop_rate')->default(0);
            $table->string('pay_method', 10);                // stripe / cash
            $table->string('payment_status', 12)->default('pending'); // pending / paid / failed / refunded
            $table->string('status', 12)->default('pending');         // pending / active / paused / stopped / cancelled
            $table->string('stripe_session_id', 190)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'end_date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 30);
            $table->string('method', 12);                    // stripe / cash / refund
            $table->integer('amount');                       // AED, negative for refunds
            $table->string('status', 12)->default('pending'); // pending / succeeded / failed / refunded
            $table->string('stripe_session_id', 190)->nullable();
            $table->string('stripe_payment_intent', 190)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // Customer requests: meal swap, delivery location change, skip a day
        Schema::create('meal_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10);                      // swap / location / skip
            $table->date('date');
            $table->string('slot', 20)->nullable();
            $table->foreignId('dish_id')->nullable()->constrained('dishes')->nullOnDelete();
            $table->string('building', 190)->nullable();
            $table->string('room_no', 50)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('status', 10)->default('pending'); // pending / approved / rejected
            $table->string('admin_note', 255)->nullable();
            $table->timestamps();
        });

        // Pause dates or stop early
        Schema::create('subscription_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10);                      // pause / stop
            $table->date('from_date');
            $table->date('to_date')->nullable();
            $table->string('reason', 500)->nullable();
            $table->unsignedInteger('refund_amount')->default(0);
            $table->string('status', 10)->default('pending'); // pending / approved / rejected
            $table->string('admin_note', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 10);                      // percent / fixed
            $table->unsignedInteger('value');
            $table->string('label', 120)->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->date('valid_until')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // In-app notifications shown on the customer dashboard
        Schema::create('customer_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->default('account');  // delivery / offer / account
            $table->string('icon', 8)->nullable();
            $table->string('title', 150);
            $table->string('body', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // WhatsApp / message templates used by the admin
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['message_templates', 'customer_notifications', 'coupons', 'subscription_requests', 'meal_changes', 'payments', 'subscriptions', 'menu_items', 'dishes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
