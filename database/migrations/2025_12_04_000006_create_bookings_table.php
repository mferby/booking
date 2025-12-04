<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->datetime('start_time');
            $table->datetime('end_time');
            $table->string('booking_reference')->unique();
            $table->timestamps();
            
            $table->index(['service_id', 'start_time']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('bookings');
    }
};