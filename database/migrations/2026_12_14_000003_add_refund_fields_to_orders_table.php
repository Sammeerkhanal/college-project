<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Order status values: pending, paid, cancelled, refund_requested, refunded.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('refund_reason')->nullable();
            $table->text('refund_note')->nullable();
            $table->timestamp('refund_requested_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['refund_reason', 'refund_note', 'refund_requested_at', 'refunded_at', 'cancelled_at']);
        });
    }
};
