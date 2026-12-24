<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind', 20);
            $table->string('serial', 100)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Who had it, from when to when. The open one (no returned_on) says where it is now.
        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('given_on');
            $table->date('returned_on')->nullable();
            $table->string('note')->nullable();
            $table->string('return_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handovers');
        Schema::dropIfExists('equipment');
    }
};
