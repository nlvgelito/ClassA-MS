<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            // Add lesson_type enum
            $table->enum('lesson_type', ['theoretical', 'practical'])->default('practical')->after('id');
        });

        // Drop foreign keys before modifying columns
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['vehicle_id']);
        });

        // Modify columns to be nullable
        Schema::table('lessons', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable()->change();
            $table->unsignedBigInteger('vehicle_id')->nullable()->change();
        });

        // Re-add foreign keys
        Schema::table('lessons', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('lesson_type');
            // Note: We can't easily revert nullable changes without data loss
            // In production, you'd want to handle this more carefully
        });
    }
};
