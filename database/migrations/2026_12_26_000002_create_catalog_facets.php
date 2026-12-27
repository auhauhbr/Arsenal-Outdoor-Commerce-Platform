<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE VIEW catalog_facets AS
            SELECT p.id AS product_id, 'category' AS facet, c.slug AS token, c.name AS label,
                   NULL::jsonb AS heading, NULL::text AS unit, 'category' AS kind, -2 AS position
            FROM products p JOIN categories c ON c.id = p.category_id
            UNION ALL
            SELECT p.id, 'brand', b.slug, jsonb_build_object('en', b.name), NULL, NULL, 'brand', -1
            FROM products p JOIN brands b ON b.id = p.brand_id
            UNION ALL
            SELECT v.product_id, a.slug,
                   coalesce(o.slug, v.boolean_value::text, trim_scale(v.number_value)::text, v.text_value->>'en'),
                   coalesce(o.name, v.text_value), a.name, a.unit, a.type, ca.position
            FROM product_attribute_values v
            JOIN category_attributes ca USING (category_id, attribute_id)
            JOIN attributes a ON a.id = v.attribute_id
            LEFT JOIN attribute_options o ON o.id = v.option_id
            WHERE ca.filterable
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW catalog_facets');
    }
};
