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
     * The quote form now asks for the country and city of both ends of the route and for the cargo details separately.
     * The quick form on a service page only asks for a phone number, so the name and email become optional.
     */
    public function up(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->string('source')->default('quote_page')->after('id');
            $table->string('origin_country')->nullable()->after('phone');
            $table->string('origin_city')->nullable()->after('origin_country');
            $table->string('destination_country')->nullable()->after('origin_city');
            $table->string('destination_city')->nullable()->after('destination_country');
            $table->string('cargo_type')->nullable()->after('solution_id');
            $table->string('cargo_name')->nullable()->after('cargo_type');
            $table->decimal('weight', 12, 2)->nullable()->after('cargo_name');
            $table->unsignedInteger('places')->nullable()->after('weight');
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
        });

        DB::table('quote_requests')->update([
            'origin_city' => DB::raw('origin'),
            'destination_city' => DB::raw('destination'),
        ]);

        Schema::table('quote_requests', function (Blueprint $table) {
            $table->dropColumn(['origin', 'destination']);
            $table->renameColumn('cargo_details', 'comment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->renameColumn('comment', 'cargo_details');
            $table->string('origin')->default('')->after('phone');
            $table->string('destination')->default('')->after('origin');
        });

        DB::table('quote_requests')->update([
            'origin' => DB::raw("coalesce(origin_city, '')"),
            'destination' => DB::raw("coalesce(destination_city, '')"),
            'name' => DB::raw("coalesce(name, '')"),
            'email' => DB::raw("coalesce(email, '')"),
        ]);

        Schema::table('quote_requests', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
            $table->dropColumn([
                'source', 'origin_country', 'origin_city', 'destination_country', 'destination_city',
                'cargo_type', 'cargo_name', 'weight', 'places',
            ]);
        });
    }
};
