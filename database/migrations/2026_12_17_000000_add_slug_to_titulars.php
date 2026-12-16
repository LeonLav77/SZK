<?php

use App\Models\Titular;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Titulars get a permanent public page, /partneri/{slug}. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titulars', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });

        DB::table('titulars')->orderBy('id')->get(['id', 'name'])->each(
            fn ($row) => DB::table('titulars')->where('id', $row->id)->update(['slug' => Titular::uniqueSlug($row->name)]),
        );
    }

    public function down(): void
    {
        Schema::table('titulars', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
