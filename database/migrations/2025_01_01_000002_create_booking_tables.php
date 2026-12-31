<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 24)->unique();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->string('customer_name');
            $t->string('customer_email')->index();
            $t->string('customer_mobile', 30);
            $t->enum('booking_type', ['individual', 'table']);
            $t->foreignId('table_id')->nullable()->constrained('tables')->restrictOnDelete();
            // Equals table_id while the table is held by this booking, NULL otherwise.
            // The unique index guarantees a table can never have two active reservations.
            $t->unsignedBigInteger('active_table_id')->nullable()->unique();
            $t->unsignedInteger('quantity');
            $t->decimal('total_amount', 12, 2);
            $t->decimal('amount_paid', 12, 2)->default(0);
            $t->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending')->index();
            $t->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $t->boolean('inventory_released')->default(false);
            $t->text('special_requirements')->nullable();
            $t->json('attendees')->nullable();
            $t->text('admin_notes')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->text('cancellation_reason')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('rejected_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
            $t->index(['event_id', 'status']);
        });

        Schema::create('booking_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ticket_category_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('table_id')->nullable()->constrained('tables')->restrictOnDelete();
            $t->string('description');
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 12, 2);
            $t->decimal('total_price', 12, 2);
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recorded_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('method', 60);
            $t->string('reference')->nullable();
            $t->decimal('amount', 12, 2);
            $t->date('paid_at');
            $t->string('receipt_path')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ticket_category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('table_id')->nullable()->constrained('tables')->nullOnDelete();
            $t->string('ticket_number', 30)->unique();
            $t->string('holder_name');
            $t->enum('status', ['valid', 'cancelled'])->default('valid');
            $t->timestamps();
        });

        Schema::create('ticket_checkins', function (Blueprint $t) {
            $t->id();
            // unique => a ticket has at most one successful check-in
            $t->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('checked_in_at');
            $t->timestamps();
        });

        Schema::create('booking_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->string('note', 500)->nullable();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $t->string('to_email')->index();
            $t->string('type', 50);
            $t->string('subject');
            $t->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $t->text('error')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('admin_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('action', 100);
            $t->string('subject_type', 100)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->text('description')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['admin_activity_logs', 'email_logs', 'booking_status_histories', 'ticket_checkins', 'tickets', 'payments', 'booking_items', 'bookings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
