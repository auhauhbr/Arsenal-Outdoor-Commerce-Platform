<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE brands (
                id bigserial PRIMARY KEY,
                name varchar(120) NOT NULL,
                slug varchar(120) NOT NULL UNIQUE,
                active boolean NOT NULL DEFAULT true,
                created_at timestamp, updated_at timestamp
            );

            CREATE TABLE categories (
                id bigserial PRIMARY KEY,
                parent_id bigint REFERENCES categories,
                name jsonb NOT NULL CHECK (length(trim(name->>'en')) > 0 AND name ? 'en'),
                description jsonb NOT NULL,
                slug varchar(120) NOT NULL UNIQUE,
                image varchar(255) NOT NULL,
                highlight_image varchar(255),
                position integer NOT NULL DEFAULT 0 CHECK (position >= 0),
                active boolean NOT NULL DEFAULT true,
                created_at timestamp, updated_at timestamp,
                CHECK (id <> parent_id)
            );
            CREATE INDEX categories_parent_order ON categories(parent_id, position);

            CREATE TABLE products (
                id bigserial PRIMARY KEY,
                brand_id bigint NOT NULL REFERENCES brands,
                category_id bigint NOT NULL REFERENCES categories,
                sku varchar(80) NOT NULL UNIQUE,
                slug varchar(150) NOT NULL UNIQUE,
                name jsonb NOT NULL,
                description jsonb NOT NULL,
                price_cents integer CHECK (price_cents >= 0),
                discount smallint NOT NULL DEFAULT 0 CHECK (discount BETWEEN 0 AND 100),
                display_cents integer GENERATED ALWAYS AS
                    ((price_cents::bigint * (100 - discount) + 50) / 100) STORED,
                status varchar(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','published','archived')),
                featured boolean NOT NULL DEFAULT false,
                is_new boolean NOT NULL DEFAULT false,
                position integer NOT NULL DEFAULT 0 CHECK (position >= 0),
                camp_position integer CHECK (camp_position >= 0),
                published_at timestamptz,
                created_at timestamp, updated_at timestamp,
                CHECK (status <> 'published' OR (published_at IS NOT NULL AND
                    coalesce(length(trim(name->>'en')), 0) > 0 AND jsonb_typeof(name->'en') = 'string')),
                CHECK (price_cents IS NOT NULL OR discount = 0),
                UNIQUE (id, category_id)
            );
            CREATE INDEX products_category_status ON products(category_id, status);
            CREATE INDEX products_brand_status ON products(brand_id, status);
            CREATE INDEX products_public_order ON products(featured DESC, position, id) WHERE status = 'published';
            CREATE INDEX products_public_date ON products(published_at DESC, id) WHERE status = 'published';
            CREATE INDEX products_public_price ON products(display_cents, id) WHERE status = 'published';

            CREATE TABLE product_images (
                id bigserial PRIMARY KEY,
                product_id bigint NOT NULL REFERENCES products ON DELETE CASCADE,
                path varchar(255) NOT NULL CHECK (path LIKE '/images/%' AND path NOT LIKE '%..%'),
                alt jsonb NOT NULL,
                position integer NOT NULL CHECK (position >= 0),
                UNIQUE (product_id, position),
                UNIQUE (product_id, path)
            );

            CREATE TABLE attributes (
                id bigserial PRIMARY KEY,
                slug varchar(80) NOT NULL UNIQUE CHECK (slug NOT IN ('category', 'brand')),
                name jsonb NOT NULL,
                type varchar(8) NOT NULL CHECK (type IN ('select','boolean','number','text')),
                unit varchar(20),
                UNIQUE (id, type)
            );
            CREATE TABLE attribute_options (
                id bigserial PRIMARY KEY,
                attribute_id bigint NOT NULL,
                type varchar(8) NOT NULL DEFAULT 'select' CHECK (type = 'select'),
                slug varchar(80) NOT NULL,
                name jsonb NOT NULL,
                FOREIGN KEY (attribute_id, type) REFERENCES attributes(id, type) ON DELETE CASCADE,
                UNIQUE (attribute_id, slug),
                UNIQUE (attribute_id, id)
            );
            CREATE TABLE category_attributes (
                category_id bigint REFERENCES categories ON DELETE CASCADE,
                attribute_id bigint REFERENCES attributes ON DELETE CASCADE,
                required boolean NOT NULL DEFAULT false,
                filterable boolean NOT NULL DEFAULT false,
                comparable boolean NOT NULL DEFAULT false,
                position integer NOT NULL DEFAULT 0 CHECK (position >= 0),
                PRIMARY KEY (category_id, attribute_id)
            );
            CREATE INDEX category_attributes_attribute ON category_attributes(attribute_id, category_id);
            CREATE TABLE product_attribute_values (
                id bigserial PRIMARY KEY,
                product_id bigint NOT NULL,
                category_id bigint NOT NULL,
                attribute_id bigint NOT NULL,
                type varchar(8) NOT NULL,
                option_id bigint,
                boolean_value boolean,
                number_value numeric(14,4),
                text_value jsonb,
                UNIQUE (product_id, attribute_id),
                FOREIGN KEY (product_id, category_id) REFERENCES products(id, category_id) ON DELETE CASCADE,
                FOREIGN KEY (category_id, attribute_id) REFERENCES category_attributes(category_id, attribute_id),
                FOREIGN KEY (attribute_id, type) REFERENCES attributes(id, type),
                FOREIGN KEY (attribute_id, option_id) REFERENCES attribute_options(attribute_id, id),
                CHECK (num_nonnulls(option_id, boolean_value, number_value, text_value) = 1),
                CHECK (CASE type
                    WHEN 'select' THEN option_id IS NOT NULL
                    WHEN 'number' THEN number_value IS NOT NULL AND number_value <> 'NaN'
                    WHEN 'boolean' THEN boolean_value IS NOT NULL
                    WHEN 'text' THEN coalesce(length(trim(text_value->>'en')), 0) > 0
                END)
            );
            CREATE INDEX values_attribute_option ON product_attribute_values(attribute_id, option_id, product_id);
            CREATE INDEX values_category_attribute ON product_attribute_values(category_id, attribute_id);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE product_attribute_values, category_attributes, attribute_options, attributes, product_images, products, categories, brands');
    }
};
