<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The five sample shops are replaced by the real store ("janle's store").
     * Their products move there and the empty sample shops are removed.
     * Does nothing when the real store doesn't exist in this database.
     */
    public function up(): void
    {
        $real = DB::table('vendors')->whereRaw('lower(name) like ?', ["janle%"])->orderBy('id')->first();
        if (!$real) {
            return;
        }

        $sample = DB::table('vendors')
            ->whereIn('name', ['Student Bites', 'Campus Corner', 'Campus Health Corner', 'Daily Mart', 'QuickStop'])
            ->where('id', '!=', $real->id)->pluck('id');

        DB::table('products')->whereIn('vendor_id', $sample)->update(['vendor_id' => $real->id]);

        // never delete a shop that has a seller account
        $withOwner = DB::table('users')->whereIn('vendor_id', $sample)->pluck('vendor_id');
        DB::table('vendors')->whereIn('id', $sample)->whereNotIn('id', $withOwner)->delete();
    }

    public function down(): void
    {
        // not reversible: the sample shops are gone
    }
};
