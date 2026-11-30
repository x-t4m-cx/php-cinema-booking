<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    


    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            



            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();

            



            $table->timestamp('expires_at')->nullable()->after('status');

            $table->timestamp('paid_at')->nullable()->after('expires_at');
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');

            



            $table->index(['movie_session_id', 'status']);
        });
    }

    


    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['movie_session_id', 'status']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'expires_at', 'paid_at', 'cancelled_at']);
        });
    }
};
