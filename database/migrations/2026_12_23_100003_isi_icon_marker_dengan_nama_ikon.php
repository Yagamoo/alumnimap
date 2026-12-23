<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** icon_marker semula berisi path gambar yang tidak pernah ada. Diganti nama ikon di komponen x-icon. */
return new class extends Migration
{
    private const IKON = [
        'teknologi-it' => ['terminal', 'markers/it.png'],
        'kuliner-kafe' => ['coffee', 'markers/kuliner.png'],
        'industri-kreatif-media' => ['clapperboard', 'markers/kreatif.png'],
        'konsultan-bisnis' => ['briefcase', 'markers/konsultan.png'],
        'ritel-percetakan' => ['shopping-bag', 'markers/ritel.png'],
        'pendidikan-pelatihan' => ['graduation-cap', 'markers/edu.png'],
    ];

    public function up(): void
    {
        foreach (self::IKON as $slug => [$ikon]) {
            DB::table('business_categories')->where('slug', $slug)
                ->where(fn ($q) => $q->whereNull('icon_marker')->orWhere('icon_marker', 'like', 'markers/%'))
                ->update(['icon_marker' => $ikon]);
        }
    }

    public function down(): void
    {
        foreach (self::IKON as $slug => [$ikon, $lama]) {
            DB::table('business_categories')->where('slug', $slug)->where('icon_marker', $ikon)->update(['icon_marker' => $lama]);
        }
    }
};
