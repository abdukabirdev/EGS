<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every service page is opened by its slug, so a service without one would break the list of services.
     */
    public function up(): void
    {
        DB::table('solutions')->whereNull('slug')->orderBy('id')->each(function (object $solution): void {
            DB::table('solutions')->where('id', $solution->id)->update(['slug' => "solution-{$solution->id}"]);
        });

        Schema::table('solutions', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solutions', function (Blueprint $table) {
            $table->string('slug')->nullable()->change();
        });
    }
};
