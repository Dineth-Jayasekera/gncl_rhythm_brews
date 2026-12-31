<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('platform_name');
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('poster_path')->nullable();
            $t->date('event_date')->nullable();
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->string('venue')->nullable();
            $t->string('address')->nullable();
            $t->string('contact_phone')->nullable();
            $t->string('contact_email')->nullable();
            $t->dateTime('booking_opens_at')->nullable();
            $t->dateTime('booking_closes_at')->nullable();
            $t->string('currency', 8)->default('LKR');
            $t->longText('terms')->nullable();
            $t->longText('booking_instructions')->nullable();
            $t->unsignedInteger('max_tickets_per_customer')->default(10);
            $t->boolean('bookings_enabled')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('event_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->string('key', 100);
            $t->text('value')->nullable();
            $t->timestamps();
            $t->unique(['event_id', 'key']);
        });

        Schema::create('email_verifications', function (Blueprint $t) {
            $t->id();
            $t->string('email')->index();
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->unsignedTinyInteger('max_attempts')->default(5);
            $t->timestamp('expires_at');
            $t->timestamp('last_sent_at');
            $t->timestamp('consumed_at')->nullable();
            $t->timestamp('invalidated_at')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
            $t->index(['email', 'created_at']);
        });

        Schema::create('ticket_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('description')->nullable();
            $t->decimal('price', 12, 2);
            $t->unsignedInteger('quantity');
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['event_id', 'name']);
        });

        Schema::create('seating_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->string('name')->default('Main Hall');
            $t->string('image_path');
            $t->unsignedInteger('image_width')->nullable();
            $t->unsignedInteger('image_height')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('tables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('seating_plan_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 50);
            $t->unsignedInteger('capacity')->default(10);
            $t->decimal('price', 12, 2);
            $t->decimal('x_percent', 7, 4)->default(10);
            $t->decimal('y_percent', 7, 4)->default(10);
            $t->decimal('width_percent', 7, 4)->default(6);
            $t->decimal('height_percent', 7, 4)->default(6);
            $t->enum('shape', ['circle', 'rectangle'])->default('circle');
            $t->boolean('is_enabled')->default(true);
            $t->timestamps();
            $t->unique(['event_id', 'name']);
        });
    }

    public function down(): void
    {
        foreach (['tables', 'seating_plans', 'ticket_categories', 'email_verifications', 'event_settings', 'events', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
