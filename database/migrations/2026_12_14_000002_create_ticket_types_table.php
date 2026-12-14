<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->integer('price');
            $table->integer('quota');
            $table->integer('available_quota');
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('ticket_type_id')->nullable()->after('event_id')
                ->constrained()->nullOnDelete();
            $table->integer('unit_price')->default(0)->after('quantity');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('ticket_type_id')->nullable()->after('event_id')
                ->constrained()->nullOnDelete();
        });

        // Every existing event gets one "General" ticket type carrying its old price and quota.
        $now = now();
        foreach (DB::table('events')->get() as $event) {
            $typeId = DB::table('ticket_types')->insertGetId([
                'event_id'        => $event->id,
                'name'            => 'General',
                'price'           => $event->price,
                'quota'           => $event->quota,
                'available_quota' => $event->available_quota,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            DB::table('order_items')->where('event_id', $event->id)->update([
                'ticket_type_id' => $typeId,
                'unit_price'     => $event->price,
            ]);
            DB::table('tickets')->where('event_id', $event->id)->update(['ticket_type_id' => $typeId]);
        }
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ticket_type_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ticket_type_id');
            $table->dropColumn('unit_price');
        });

        Schema::dropIfExists('ticket_types');
    }
};
