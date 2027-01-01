<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Fautes de frappe relevées dans les postes (« Assitant ») et la boutique (« Sweet shirt »). Les commandes passées gardent leur libellé. */
return new class extends Migration
{
    private const FIXES = [
        ['org_nodes', 'title', 'Assitant', 'Assistant'],
        ['org_nodes', 'title', 'assitant', 'assistant'],
        ['club_template_slots', 'title', 'Assitant', 'Assistant'],
        ['club_template_slots', 'title', 'assitant', 'assistant'],
        ['store_products', 'name', 'Sweet shirt', 'Sweat-shirt'],
        ['store_products', 'name', 'Sweet Shirt', 'Sweat-shirt'],
        ['store_products', 'name', 'sweet shirt', 'sweat-shirt'],
        ['store_packs', 'name', 'Sweet shirt', 'Sweat-shirt'],
        ['store_packs', 'name', 'Sweet Shirt', 'Sweat-shirt'],
        ['store_packs', 'name', 'sweet shirt', 'sweat-shirt'],
    ];

    public function up(): void
    {
        foreach (self::FIXES as [$table, $column, $wrong, $right]) {
            DB::table($table)->where($column, 'like', "%{$wrong}%")
                ->update([$column => DB::raw("replace({$column}, '{$wrong}', '{$right}')")]);
        }
    }

    public function down(): void
    {
        // Correction de texte : rien à annuler.
    }
};
