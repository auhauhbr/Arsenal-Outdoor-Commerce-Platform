<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    private static function text(string $en, string $es, string $pt): string
    {
        return json_encode(['en' => $en, 'es' => $es, 'pt-BR' => $pt], JSON_THROW_ON_ERROR);
    }

    public function run(): void
    {
        DB::transaction(function () {
            $departments = [
                'camping' => [self::text('Camping', 'Camping', 'Camping'), self::text('Shelter and comfort for camp.', 'Refugio y comodidad en el campamento.', 'Abrigo e conforto no acampamento.')],
                'fishing' => [self::text('Fishing', 'Pesca', 'Pesca'), self::text('Fishing gear for rivers and lakes.', 'Pesca en ríos y lagos.', 'Pesca em rios e lagos.')],
                'clothing' => [self::text('Clothing', 'Ropa', 'Vestuário'), self::text('Layers for changing weather.', 'Prendas para el clima cambiante.', 'Roupas para mudanças de clima.')],
                'footwear' => [self::text('Footwear', 'Calzado', 'Calçados'), self::text('Footwear for the trail.', 'Calzado para senderos.', 'Calçados para trilhas.')],
                'packs' => [self::text('Backpacks', 'Mochilas', 'Mochilas'), self::text('Carry your gear on the trail.', 'Lleva tu equipo de senderismo.', 'Transporte seus equipamentos na trilha.')],
                'optics' => [self::text('Optics', 'Óptica', 'Óptica'), self::text('A closer look at wildlife.', 'Observa la fauna de cerca.', 'Observe a fauna de perto.')],
                'coolers' => [self::text('Coolers', 'Neveras', 'Caixas térmicas'), self::text('Cold storage for the outdoors.', 'Conservación en frío al aire libre.', 'Conservação a frio ao ar livre.')],
                'lighting' => [self::text('Lighting', 'Iluminación', 'Iluminação'), self::text('Light after sundown.', 'Luz al anochecer.', 'Iluminação ao anoitecer.')],
            ];
            $categories = [];
            $now = now();
            foreach ($departments as $slug => [$name,$description]) {
                $categories[] = compact('slug', 'name', 'description') + [
                    'image' => "/images/departments/$slug.webp",
                    'highlight_image' => in_array($slug, ['camping', 'fishing', 'footwear']) ? "/images/$slug.webp" : null,
                    'position' => count($categories), 'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('categories')->upsert($categories, ['slug'], ['name', 'description', 'image', 'highlight_image', 'position']);
            $categoryIds = DB::table('categories')->whereIn('slug', array_keys($departments))->pluck('id', 'slug');

            // Slug, brand, category, price, discount, new arrival, name, description, material, color, weight, waterproof.
            $items = [
                ['boot', 'Ironwood', 'footwear', 13999, 30, false, self::text('Summit Mid Waterproof Hiking Boots', 'Botas impermeables Summit Mid', 'Botas impermeáveis de trilha Summit Mid'), self::text('Leather upper with a padded ankle and a rugged sole.', 'Botas de cuero con tobillo acolchado y suela resistente.', 'Cabedal de couro com tornozelo acolchoado e solado resistente.'), 'leather', 'brown', 1100, true],
                ['pack', 'North Fork', 'packs', 8950, 0, true, self::text('Timberline 35L Trail Pack', 'Mochila de senderismo Timberline 35 L', 'Mochila de trilha Timberline 35 L'), self::text('35 L pack with adjustable compression straps.', 'Mochila de 35 L con correas de compresión ajustables.', 'Mochila de 35 L com fitas de compressão ajustáveis.'), 'nylon', 'green', 920, false],
                ['jacket', 'Cedar Range', 'clothing', 11999, 25, false, self::text('Ridgeline Rain Jacket', 'Chaqueta de lluvia Ridgeline', 'Jaqueta impermeável Ridgeline'), self::text('Hooded rain shell with zippered pockets.', 'Chaqueta impermeable con capucha y bolsillos con cremallera.', 'Jaqueta com capuz e bolsos com zíper.'), 'nylon', 'orange', 470, true],
                ['reel', 'Driftwater', 'fishing', 7499, 0, false, self::text('Riverbend 2500 Spinning Reel', 'Carrete de pesca Riverbend 2500', 'Molinete de pesca Riverbend 2500'), self::text('Compact spinning reel with a metal spool.', 'Carrete compacto con bobina metálica.', 'Molinete compacto com carretel metálico.'), 'aluminum', 'silver', 280, null],
                ['tent', 'Ozark Field', 'camping', 15999, 20, false, self::text('Canyon 3-Person Dome Tent', 'Tienda iglú Canyon para 3 personas', 'Barraca iglu Canyon para 3 pessoas'), self::text('Three-person shelter with a covered entrance.', 'Tienda para tres personas con entrada cubierta.', 'Abrigo para três pessoas com entrada coberta.'), 'polyester', 'orange', 3100, true],
                ['binoculars', 'Timber Peak', 'optics', 12499, 0, true, self::text('Ridge 10×42 Binoculars', 'Prismáticos Ridge 10×42', 'Binóculos Ridge 10×42'), self::text('10× magnification and 42 mm objective lenses.', 'Aumento de 10× y objetivos de 42 mm.', 'Ampliação de 10× e objetivas de 42 mm.'), 'aluminum', 'black', 650, true],
                ['shirt', 'Ironwood', 'clothing', 5499, 0, true, self::text('Heritage Flannel Shirt', 'Camisa de franela Heritage', 'Camisa de flanela Heritage'), self::text('Soft brushed cotton with a red and black check.', 'Algodón suave a cuadros rojos y negros.', 'Algodão macio com estampa xadrez vermelha e preta.'), 'cotton', 'red', 330, false],
                ['cap', 'Arsenal', 'clothing', 2499, 0, true, self::text('Mountain Patch Canvas Cap', 'Gorra de lona Mountain Patch', 'Boné de lona Mountain Patch'), self::text('Adjustable canvas cap with a mountain patch.', 'Gorra ajustable con parche de montaña.', 'Boné ajustável com emblema de montanha.'), 'cotton', 'brown', 95, false],
                ['cooler', 'North Fork', 'coolers', 18999, 0, true, self::text('Outpost 45 Hard Cooler', 'Nevera rígida Outpost 45', 'Caixa térmica rígida Outpost 45'), self::text('Insulated hard shell with twin front latches.', 'Caja aislada rígida con dos cierres frontales.', 'Caixa rígida com isolamento e duas travas frontais.'), 'plastic', 'green', 7400, null],
                ['chair', 'Ozark Field', 'camping', 4999, 20, false, self::text('Folding Canvas Chair', 'Silla plegable de lona', 'Cadeira dobrável de lona'), self::text('Folding steel frame and a canvas seat.', 'Estructura de acero plegable y asiento de lona.', 'Estrutura dobrável de aço e assento de lona.'), 'steel', 'brown', 2400, false],
                ['lantern', 'Ironwood', 'lighting', 3999, 0, true, self::text('Pioneer Camp Lantern', 'Farol de camping Pioneer', 'Lampião de camping Pioneer'), self::text('Portable lantern with a hanging handle.', 'Farol portátil con asa para colgar.', 'Lampião portátil com alça para pendurar.'), 'steel', 'green', 550, false],
                ['cup', 'North Fork', 'camping', 2999, 0, false, self::text('Creekside Insulated Tumbler', 'Vaso térmico Creekside', 'Copo térmico Creekside'), self::text('Double-wall insulated cup with a clear lid.', 'Vaso de doble pared con tapa transparente.', 'Copo de parede dupla com tampa transparente.'), 'steel', 'green', 310, true],
            ];
            $brands = [];
            foreach (array_unique(array_column($items, 1)) as $name) {
                $brands[] = ['slug' => Str::slug($name), 'name' => $name, 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('brands')->upsert($brands, ['slug'], ['name']);
            $brandIds = DB::table('brands')->whereIn('slug', array_column($brands, 'slug'))->pluck('id', 'name');

            $attributes = [
                ['material', 'select', self::text('Material', 'Material', 'Material'), null],
                ['color', 'select', self::text('Color', 'Color', 'Cor'), null],
                ['weight', 'number', self::text('Weight', 'Peso', 'Peso'), 'g'],
                ['waterproof', 'boolean', self::text('Waterproof', 'Impermeable', 'Impermeável'), null],
                ['care', 'text', self::text('Care', 'Cuidado', 'Cuidados'), null],
            ];
            $rows = [];
            foreach ($attributes as [$slug,$type,$name,$unit]) {
                $rows[] = compact('slug', 'type', 'name', 'unit');
            }
            DB::table('attributes')->upsert($rows, ['slug'], ['name', 'unit']);
            $attributeIds = DB::table('attributes')->whereIn('slug', array_column($attributes, 0))->pluck('id', 'slug');
            $options = [
                'material' => [
                    'leather' => self::text('Leather', 'Cuero', 'Couro'),
                    'nylon' => self::text('Nylon', 'Nailon', 'Náilon'),
                    'aluminum' => self::text('Aluminum', 'Aluminio', 'Alumínio'),
                    'polyester' => self::text('Polyester', 'Poliéster', 'Poliéster'),
                    'cotton' => self::text('Cotton', 'Algodón', 'Algodão'),
                    'plastic' => self::text('Plastic', 'Plástico', 'Plástico'),
                    'steel' => self::text('Steel', 'Acero', 'Aço'),
                ],
                'color' => [
                    'brown' => self::text('Brown', 'Marrón', 'Marrom'),
                    'green' => self::text('Green', 'Verde', 'Verde'),
                    'orange' => self::text('Orange', 'Naranja', 'Laranja'),
                    'silver' => self::text('Silver', 'Plateado', 'Prata'),
                    'black' => self::text('Black', 'Negro', 'Preto'),
                    'red' => self::text('Red', 'Rojo', 'Vermelho'),
                ],
            ];
            $rows = [];
            foreach ($options as $attribute => $entries) {
                foreach ($entries as $slug => $name) {
                    $rows[] = ['attribute_id' => $attributeIds[$attribute], 'slug' => $slug, 'name' => $name];
                }
            }
            DB::table('attribute_options')->upsert($rows, ['attribute_id', 'slug'], ['name']);
            $optionIds = DB::table('attribute_options')->whereIn('attribute_id', $attributeIds)->get()->groupBy('attribute_id')->map->pluck('id', 'slug');

            $links = [];
            foreach ($categoryIds as $category => $categoryId) {
                foreach ($attributes as $position => [$attribute]) {
                    if ($attribute === 'waterproof' && in_array($category, ['fishing', 'coolers'])) {
                        continue;
                    }
                    if ($attribute === 'care' && $category !== 'clothing') {
                        continue;
                    }
                    $links[] = ['category_id' => $categoryId, 'attribute_id' => $attributeIds[$attribute],
                        'required' => $attribute === 'material', 'filterable' => true, 'comparable' => true, 'position' => $position];
                }
            }
            DB::table('category_attributes')->upsert($links, ['category_id', 'attribute_id'], ['required', 'filterable', 'comparable', 'position']);

            $products = [];
            $camp = array_flip(['cup', 'lantern', 'chair', 'cooler', 'tent', 'pack']);
            foreach ($items as $position => [$slug,$brand,$category,$price,$discount,$fresh,$name,$description]) {
                $products[] = compact('slug', 'position', 'name', 'description', 'discount') + [
                    'sku' => 'ARS-'.strtoupper($slug), 'price_cents' => $price,
                    'category_id' => $categoryIds[$category], 'brand_id' => $brandIds[$brand],
                    'featured' => true, 'is_new' => $fresh, 'camp_position' => $camp[$slug] ?? null,
                    'status' => 'published', 'published_at' => now()->subDays($fresh ? $position : 30 + $position),
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('products')->upsert($products, ['sku'], ['name', 'description', 'price_cents', 'discount', 'position', 'camp_position', 'featured', 'is_new']);
            $ids = DB::table('products')->whereIn('sku', array_column($products, 'sku'))->pluck('id', 'slug');
            $images = $values = [];
            foreach ($items as [$slug,,$category,,,,$name,,$material,$color,$weight,$waterproof]) {
                $images[] = ['product_id' => $ids[$slug], 'path' => "/images/gear/$slug.webp", 'alt' => $name, 'position' => 0];
                $specs = compact('material', 'color', 'weight', 'waterproof');
                if ($category === 'clothing') {
                    $specs['care'] = $slug === 'shirt' ? self::text('Machine wash', 'Lavar a máquina', 'Lavar à máquina') : self::text('Hand wash', 'Lavar a mano', 'Lavar à mão');
                }
                foreach ($attributes as [$attribute,$type]) {
                    $value = $specs[$attribute] ?? null;
                    if ($value === null) {
                        continue;
                    }
                    $attributeId = $attributeIds[$attribute];
                    $values[] = ['product_id' => $ids[$slug], 'category_id' => $categoryIds[$category],
                        'attribute_id' => $attributeId, 'type' => $type,
                        'option_id' => $type === 'select' ? $optionIds[$attributeId][$value] : null,
                        'boolean_value' => $type === 'boolean' ? $value : null,
                        'number_value' => $type === 'number' ? $value : null,
                        'text_value' => $type === 'text' ? $value : null];
                }
            }
            DB::table('product_images')->upsert($images, ['product_id', 'position'], ['path', 'alt']);
            DB::table('product_attribute_values')->upsert($values, ['product_id', 'attribute_id'], ['option_id', 'boolean_value', 'number_value', 'text_value']);
        });
    }
}
