<?php

use App\Enums\MovieSessionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    


    public function up(): void
    {
        Schema::create('movie_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hall_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->decimal('price', 8, 2);
            $table->string('status')->default(MovieSessionStatus::Scheduled->value);
            $table->timestamps();

             
            $table->unique(['hall_id', 'starts_at']);
        });
    }

    


    public function down(): void
    {
        Schema::dropIfExists('movie_sessions');
    }
};
