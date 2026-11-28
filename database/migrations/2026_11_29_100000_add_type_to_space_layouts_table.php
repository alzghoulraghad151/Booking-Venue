<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The owner now picks a layout type from a fixed list (SpaceLayout::TYPES) instead of
 * typing a free name; the type drives the icon on the public pages. Existing layouts
 * are filled from their name, anything unrecognised becomes "other". Names are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('space_layouts', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->after('name');
        });

        DB::table('space_layouts')->select(['id', 'name'])->orderBy('id')->chunkById(200, function ($layouts): void {
            foreach ($layouts as $layout) {
                $name = strtolower($layout->name);
                $type = match (true) {
                    str_contains($name, 'theatre') || str_contains($name, 'theater') => 'theatre',
                    str_contains($name, 'banquet') || str_contains($name, 'dining') || str_contains($name, 'dinner') => 'banquet',
                    str_contains($name, 'boardroom') => 'boardroom',
                    str_contains($name, 'classroom') => 'classroom',
                    str_contains($name, 'u-shape') || str_contains($name, 'u shape') => 'u-shape',
                    str_contains($name, 'cabaret') => 'cabaret',
                    str_contains($name, 'standing') || str_contains($name, 'reception') || str_contains($name, 'cocktail') => 'standing',
                    default => 'other',
                };
                DB::table('space_layouts')->where('id', $layout->id)->update(['type' => $type]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('space_layouts', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
