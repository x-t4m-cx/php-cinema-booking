<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    


    public function up(): void
    {
        




        Schema::table('movie_sessions', function (Blueprint $table) {
            $table->dropUnique(['hall_id', 'starts_at']);
        });

        



        Schema::table('movie_sessions', function (Blueprint $table) {
            $table->dropColumn('ends_at');
        });

        Schema::table('movie_sessions', function (Blueprint $table) {
            $table->index(['hall_id', 'starts_at']);
        });
    }

    


    public function down(): void
    {
        Schema::table('movie_sessions', function (Blueprint $table) {
            $table->dropIndex(['hall_id', 'starts_at']);
        });

        Schema::table('movie_sessions', function (Blueprint $table) {
            $table->dateTime('ends_at')->nullable()->after('starts_at');
            $table->unique(['hall_id', 'starts_at']);
        });
    }
};
