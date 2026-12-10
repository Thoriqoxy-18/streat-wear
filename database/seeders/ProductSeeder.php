<?php

namespace Database\Seeders;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $sneakers = Category::where('slug', 'sneakers')->first()->id;
        $apparel = Category::where('slug', 'apparel')->first()->id;
        $jackets = Category::where('slug', 'jackets')->first()->id;
        $accessories = Category::where('slug', 'accessories')->first()->id;

        $raka = User::where('email', 'seller@lapak.id')->first();
        $dimas = User::where('email', 'dimas@example.com')->first();
        $admin = User::where('email', 'admin@lapak.id')->first();

        $products = [
            [
                'seller' => $raka,
                'category_id' => $sneakers,
                'name' => 'Nike SB Dunk Low "Panda"',
                'description' => 'Nike SB Dunk Low warna hitam-putih klasik. Kondisi 9/10, dipakai 3x, minus box.',
                'brand' => 'Nike',
                'size' => 'EU 42',
                'condition' => ProductCondition::LikeNew,
                'price' => 1_750_000,
                'original_price' => 2_100_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $raka,
                'category_id' => $sneakers,
                'name' => 'Nike Air Force 1 \'07 White',
                'description' => 'AF1 putih all-time classic. Kondisi 8/10, bekas pakai tapi sangat terawat.',
                'brand' => 'Nike',
                'size' => 'EU 43',
                'condition' => ProductCondition::UsedGood,
                'price' => 950_000,
                'original_price' => 1_450_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $raka,
                'category_id' => $sneakers,
                'name' => 'Adidas Samba OG "Core Black"',
                'description' => 'Samba OG black-white, 9/10. Langka dan masih sangat bagus.',
                'brand' => 'Adidas',
                'size' => 'EU 41',
                'condition' => ProductCondition::LikeNew,
                'price' => 1_300_000,
                'original_price' => 1_650_000,
                'is_negotiable' => false,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $dimas,
                'category_id' => $sneakers,
                'name' => 'New Balance 550 White Green',
                'description' => 'NB 550 warna white-green. Kondisi 8.5/10.',
                'brand' => 'New Balance',
                'size' => 'EU 42',
                'condition' => ProductCondition::UsedGood,
                'price' => 1_150_000,
                'original_price' => 1_700_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $dimas,
                'category_id' => $sneakers,
                'name' => 'Vans Old Skool Black White',
                'description' => 'Vans Old Skool klasik, 7/10, nyaman untuk daily.',
                'brand' => 'Vans',
                'size' => 'EU 41',
                'condition' => ProductCondition::UsedGood,
                'price' => 450_000,
                'original_price' => 900_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $raka,
                'category_id' => $apparel,
                'name' => 'Stussy Basic Staple Tee Black',
                'description' => 'Kaos Stussy hitam polos, ukuran M. 9/10.',
                'brand' => 'Stussy',
                'size' => 'M',
                'condition' => ProductCondition::LikeNew,
                'price' => 350_000,
                'original_price' => 650_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $dimas,
                'category_id' => $apparel,
                'name' => 'Carhartt WIP Loose Fit Hoodie',
                'description' => 'Hoodie Carhartt WIP charcoal, ukuran L. Tebal dan hangat.',
                'brand' => 'Carhartt WIP',
                'size' => 'L',
                'condition' => ProductCondition::LikeNew,
                'price' => 1_050_000,
                'original_price' => 1_600_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $dimas,
                'category_id' => $jackets,
                'name' => 'Carhartt Detroit Jacket Brown',
                'description' => 'Jaket Detroit classic, warna brown. Kondisi 8/10, ada wear vintage.',
                'brand' => 'Carhartt',
                'size' => 'M',
                'condition' => ProductCondition::UsedGood,
                'price' => 1_500_000,
                'original_price' => 2_400_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $raka,
                'category_id' => $accessories,
                'name' => 'New Era 59FIFTY Yankees Black',
                'description' => 'Topi New Era 59FIFTY New York Yankees hitam. 9/10.',
                'brand' => 'New Era',
                'size' => 'OSFM',
                'condition' => ProductCondition::LikeNew,
                'price' => 500_000,
                'original_price' => 750_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $dimas,
                'category_id' => $accessories,
                'name' => 'Palace P-Clip Bucket Hat',
                'description' => 'Bucket hat Palace, warna black. 8/10.',
                'brand' => 'Palace',
                'size' => 'OSFM',
                'condition' => ProductCondition::UsedGood,
                'price' => 380_000,
                'original_price' => 600_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Approved,
            ],
            [
                'seller' => $dimas,
                'category_id' => $sneakers,
                'name' => 'Nike Air Jordan 1 Mid "Chicago"',
                'description' => 'AJ1 Mid Chicago replica-free, 100% original. Kondisi 9/10. Menunggu verifikasi admin.',
                'brand' => 'Nike',
                'size' => 'EU 42',
                'condition' => ProductCondition::BrandNew,
                'price' => 2_450_000,
                'original_price' => 3_100_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Pending,
            ],
            [
                'seller' => $dimas,
                'category_id' => $apparel,
                'name' => 'Champion Reverse Weave Hoodie Grey',
                'description' => 'Hoodie Champion Reverse Weave abu-abu, ukuran M. Kondisi 6/10.',
                'brand' => 'Champion',
                'size' => 'M',
                'condition' => ProductCondition::HeavilyUsed,
                'price' => 280_000,
                'original_price' => 800_000,
                'is_negotiable' => true,
                'status' => ProductStatus::Rejected,
            ],
        ];

        foreach ($products as $product) {
            $data = $product;
            unset($data['seller']);

            $imagePath = $this->storeProductImage($product);

            Product::create([
                ...$data,
                'slug' => Str::slug($product['name']).'-'.strtolower(Str::random(6)),
                'seller_id' => $product['seller']->id,
                'images' => $imagePath ? [$imagePath] : [],
                'verified_by' => $product['status'] === ProductStatus::Approved ? $admin->id : null,
                'verified_at' => $product['status'] === ProductStatus::Approved ? now()->subDays(rand(2, 20)) : null,
                'view_count' => rand(5, 120),
            ]);
        }
    }

    /**
     * Cari foto asli dari prototipe (database/seeders/assets) yang cocok dgn produk.
     * Kembalikan path file asset, atau null untuk fallback SVG.
     */
    protected function assetFor(string $name): ?string
    {
        $map = [
            'Nike SB Dunk' => 'nike-sb-dunk-low-pro',
            'Air Force 1' => 'nike-air-force-1-07',
            'Samba' => 'adidas-samba-og',
            'New Balance 550' => 'new-balance-550',
            'Vans' => 'nike-air-max-90-hitam',
            'Air Jordan 1' => 'air-jordan-1-banned',
            'Carhartt WIP Loose Fit Hoodie' => 'hoodie-oversize',
            'Carhartt Detroit' => 'carhartt-hooded-jacket',
            'Champion Reverse Weave' => 'hoodie-oversize',
            'Stussy' => 'flannel-shirt',
        ];

        foreach ($map as $needle => $key) {
            if (stripos($name, $needle) !== false) {
                $file = __DIR__.'/assets/'.$key.'.jpg';

                return is_file($file) ? $file : null;
            }
        }

        return null;
    }

    /**
     * Pasang foto produk: pakai foto asli (asset) kalau cocok,
     * kalau tidak buat gambar demo SVG.
     */
    protected function storeProductImage(array $product): ?string
    {
        $name = $product['name'];
        $brand = $product['brand'] ?? '';
        $sellerId = $product['seller']->id;
        $slug = Str::slug($name).'-'.substr(md5($name), 0, 6);

        $asset = $this->assetFor($name);

        if ($asset !== null) {
            $path = 'products/'.$sellerId.'/'.$slug.'.jpg';

            return Storage::disk('public')->put($path, file_get_contents($asset)) ? $path : null;
        }

        $palette = ['#1f1c17', '#262219', '#2a251d', '#201d18', '#2c281e'];
        $bg = $palette[abs(crc32($name)) % count($palette)];
        $initials = strtoupper(mb_substr(trim($name), 0, 2) ?: 'C');
        $label = htmlspecialchars(mb_strtoupper(mb_substr($name, 0, 24)), ENT_QUOTES);
        $brandLabel = htmlspecialchars(mb_strtoupper(mb_substr($brand, 0, 20)), ENT_QUOTES);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="450">'
            .'<rect width="600" height="450" fill="'.$bg.'"/>'
            .'<rect x="2" y="2" width="596" height="446" fill="none" stroke="rgba(234,227,207,.16)" stroke-width="2" stroke-dasharray="8 6"/>'
            .'<circle cx="300" cy="205" r="118" fill="none" stroke="rgba(198,83,31,.55)" stroke-width="2" stroke-dasharray="10 8"/>'
            .'<text x="300" y="245" font-family="Courier New,monospace" font-size="118" font-weight="bold" fill="rgba(234,227,207,.92)" text-anchor="middle">'.$initials.'</text>'
            .'<text x="300" y="315" font-family="Courier New,monospace" font-size="26" font-weight="bold" fill="#eae3cf" text-anchor="middle">'.$label.'</text>'
            .'<text x="300" y="348" font-family="Courier New,monospace" font-size="16" fill="#c6531f" text-anchor="middle">'.$brandLabel.'</text>'
            .'<text x="300" y="415" font-family="Courier New,monospace" font-size="12" fill="#7c7157" text-anchor="middle">PRELOVED · CULTURE.</text>'
            .'</svg>';

        $path = 'products/'.$sellerId.'/'.$slug.'.svg';

        return Storage::disk('public')->put($path, $svg) ? $path : null;
    }
}
