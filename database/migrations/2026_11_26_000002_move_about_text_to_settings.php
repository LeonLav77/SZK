<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "O projektu" text moved from editions to the global settings. Carry over the text of the
 * active edition (or the newest one), unless the settings already have their own.
 */
return new class extends Migration
{
    public function up(): void
    {
        $edition = DB::table('editions')->where('status', 'active')->first()
            ?? DB::table('editions')->orderByDesc('id')->first();

        foreach (['about_title', 'about_body'] as $key) {
            $value = $edition?->{$key};
            if (filled($value) && ! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value]);
            }
        }
    }

    public function down(): void
    {
        // Leave the settings as they are; the edition columns were never removed.
    }
};
