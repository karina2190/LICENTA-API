<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->string('schedule')->nullable()->after('description'); 
            $table->text('responsibilities')->nullable()->after('schedule'); 
            $table->text('skills')->nullable()->after('responsibilities'); 
            $table->text('benefits')->nullable()->after('performance_bonus'); 
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn(['schedule', 'responsibilities', 'skills', 'benefits']);
        });
    }
};