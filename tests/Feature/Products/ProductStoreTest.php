<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());
});

test('the product seeder assigns Ariston products to the correct subcategories idempotently', function () {
    $ariston = Category::factory()->create([
        'name' => 'Ariston',
        'parent_id' => null,
    ]);
    $indirectWaterHeater = Category::factory()->create([
        'name' => 'Bình nước nóng gián tiếp',
        'parent_id' => $ariston->id,
    ]);

    foreach (['AR-40 PTP HX', 'AR-80PTP HX'] as $heatPumpName) {
        Product::query()->create([
            'name' => $heatPumpName,
            'category_id' => $ariston->id,
            'subcategory_id' => $indirectWaterHeater->id,
            'description' => 'Sản phẩm đã được phân loại sai.',
            'price' => 0,
            'quantity' => 0,
        ]);
    }

    $this->seed(ProductSeeder::class);
    $productCount = Product::query()->count();
    $this->seed(ProductSeeder::class);

    expect(Product::query()->count())->toBe($productCount);

    $products = [
        'SLIM3 30B VN' => [
            'title' => 'Dung tích 30L, vừa vặn cho gia đình.',
            'capacity' => '- Dung tích: 30L',
            'image' => 'SLIM3_30B_VN.png',
            'subcategory' => 'Bình nước nóng gián tiếp',
        ],
        'SLIM3 20B VN' => [
            'title' => 'Dung tích 20L · Thiết kế gọn cho gia đình.',
            'capacity' => '- Dung tích: 20L',
            'image' => 'SLIM3_20B_VN.png',
            'subcategory' => 'Bình nước nóng gián tiếp',
        ],
    ];

    foreach ($products as $name => $expected) {
        $product = Product::query()->where('name', $name)->sole();

        expect($product->product_title)->toBe($expected['title'])
            ->and($product->origin)->toBe('Việt Nam')
            ->and($product->category->name)->toBe('Ariston')
            ->and($product->subcategory->name)->toBe($expected['subcategory'])
            ->and($product->description)->toContain($expected['capacity'])
            ->and($product->description)->toContain('- Nguồn cấp: 1/220/50 (Ph/V/Hz)')
            ->and($product->quantity)->toBe(0)
            ->and($product->images)->toHaveCount(1);
        Storage::disk('public')->assertExists($product->images->first()->path);
    }

    foreach (['AR-40 PTP HX', 'AR-80PTP HX'] as $heatPumpName) {
        $heatPump = Product::query()->where('name', $heatPumpName)->sole();

        expect($heatPump->category->name)->toBe('Ariston')
            ->and($heatPump->subcategory->name)->toBe('Bơm nhiệt nước nóng');
    }

    expect(Product::query()->where('name', 'SLIM3 20B VN')->value('description'))
        ->toContain('- Thời gian gia nhiệt 25 phút')
        ->toContain('- Tổn thất nhiệt: 0.65 KWh/24hr');

    $expectedOrigins = [
        'SLIM3 30B VN' => 'Việt Nam',
        'SLIM3 20B VN' => 'Việt Nam',
        'AN3 15 B VN' => 'Việt Nam',
        'AN3 30B VN' => 'Việt Nam',
        'PRO R S 30 SH 2.5 FE' => 'Việt Nam',
        'PRO R S 40 SH 2.5 FE' => 'Trung Quốc',
        'PRO R 50 V 2.5 FE' => 'Trung Quốc',
        'PRO R 50 SH 2.5 FE' => 'Trung Quốc',
        'PRO R 80 V 2.5 FE' => 'Trung Quốc',
        'PRO R 80 H 2.5 FE' => 'Trung Quốc',
        'PRO R 100 V 2.5 FE' => 'Trung Quốc',
        'PRO R 100 H 2.5 FE' => 'Trung Quốc',
        'ARI 150 HORB 560 THER MO EU' => 'Trung Quốc',
        'AR-20STP HX' => 'Trung Quốc',
        'AR-50STP HX' => 'Trung Quốc',
        'AR-40 PTP HX' => 'Trung Quốc',
        'AR-80PTP HX' => 'Trung Quốc',
        'K-Flex ST' => 'Malaysia',
        'K-Flex K-Protect' => 'Malaysia',
        'K-Flex M-Flex' => 'Việt Nam',
    ];

    foreach ($expectedOrigins as $productName => $expectedOrigin) {
        expect(Product::query()->where('name', $productName)->value('origin'))->toBe($expectedOrigin);
    }
});

test('products can be created with their images', function () {
    $parent = Category::factory()->create(['name' => 'Ariston']);
    $child = Category::factory()->create([
        'name' => 'Bình nước nóng gián tiếp',
        'parent_id' => $parent->id,
    ]);
    $images = [
        'https://example.com/product.jpg',
        'data:image/webp;base64,ZmFrZQ==',
    ];
    $description = "Mô tả dòng một\nMô tả dòng hai";

    $response = $this->post(route('admin.products.store'), [
        'name' => 'Bình nước nóng',
        'product_title' => 'Bình Ariston cao cấp',
        'origin' => 'Việt Nam',
        'category_id' => $parent->id,
        'subcategory_id' => $child->id,
        'tag' => 1,
        'price' => 2190000,
        'description' => $description,
        'images' => $images,
    ]);

    $response->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();

    expect($product->name)->toBe('Bình nước nóng')
        ->and($product->product_title)->toBe('Bình Ariston cao cấp')
        ->and($product->origin)->toBe('Việt Nam')
        ->and($product->description)->toBe($description)
        ->and($product->category_id)->toBe($parent->id)
        ->and($product->subcategory_id)->toBe($child->id)
        ->and($product->quantity)->toBe(0)
        ->and($product->load('images')->image)->toHaveCount(2)
        ->and($product->image[0])->toBe('https://example.com/product.jpg')
        ->and($product->image[1])->toStartWith('/storage/products/');
    Storage::disk('public')->assertExists($product->images[1]->path);
});

test('products cannot be created with a subcategory from another category', function () {
    $parent = Category::factory()->create(['name' => 'Ariston']);
    $otherParent = Category::factory()->create(['name' => 'K-FLEX']);
    $otherChild = Category::factory()->create([
        'name' => 'Cao su lưu hóa NBR',
        'parent_id' => $otherParent->id,
    ]);

    $response = $this
        ->from(route('admin.products.index'))
        ->post(route('admin.products.store'), [
            'name' => 'Bình nước nóng',
            'product_title' => 'Bình Ariston',
            'category_id' => $parent->id,
            'subcategory_id' => $otherChild->id,
            'tag' => 1,
            'price' => 2190000,
            'description' => 'Mô tả sản phẩm',
            'images' => [],
        ]);

    $response->assertRedirect(route('admin.products.index'))
        ->assertSessionHasErrors('subcategory_id');

    expect(Product::query()->count())->toBe(0);
});

test('products can be updated with their images', function () {
    $oldParent = Category::factory()->create(['name' => 'Ariston']);
    $oldChild = Category::factory()->create([
        'name' => 'Bình nước nóng trực tiếp',
        'parent_id' => $oldParent->id,
    ]);
    $newParent = Category::factory()->create(['name' => 'K-FLEX']);
    $newChild = Category::factory()->create([
        'name' => 'Polyolefin XLPE',
        'parent_id' => $newParent->id,
    ]);
    $product = Product::create([
        'name' => 'Sản phẩm cũ',
        'category_id' => $oldParent->id,
        'subcategory_id' => $oldChild->id,
        'description' => 'Mô tả cũ',
        'price' => 100000,
        'quantity' => 3,
    ]);
    $product->syncImagePaths(['https://example.com/old.jpg']);
    $images = ['https://example.com/new.jpg'];

    $response = $this->put(route('admin.products.update', $product), [
        'name' => 'Sản phẩm mới',
        'product_title' => 'Tiêu đề mới',
        'category_id' => $newParent->id,
        'subcategory_id' => $newChild->id,
        'tag' => 1,
        'price' => 250000,
        'description' => 'Mô tả mới',
        'images' => $images,
    ]);

    $response->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->name)->toBe('Sản phẩm mới')
        ->and($product->fresh()->product_title)->toBe('Tiêu đề mới')
        ->and($product->fresh()->category_id)->toBe($newParent->id)
        ->and($product->fresh()->subcategory_id)->toBe($newChild->id)
        ->and($product->fresh()->tag)->toBe(Product::TAG_FEATURED)
        ->and($product->fresh()->quantity)->toBe(3)
        ->and($product->fresh()->load('images')->image)->toBe($images);
});

test('products default to regular tag 0 and only allow regular 0 or featured 1 tags', function () {
    $parent = Category::factory()->create(['name' => 'Ariston']);
    $child = Category::factory()->create([
        'name' => 'Bình nước nóng gián tiếp',
        'parent_id' => $parent->id,
    ]);

    $this->post(route('admin.products.store'), [
        'name' => 'Sản phẩm mặc định',
        'product_title' => 'Loại thông thường',
        'category_id' => $parent->id,
        'subcategory_id' => $child->id,
        'price' => 1500000,
        'description' => 'Mô tả sản phẩm thông thường',
        'images' => [],
    ])->assertRedirect(route('admin.products.index'));

    $product = Product::query()->sole();
    expect($product->tag)->toBe(Product::TAG_REGULAR);

    $this->from(route('admin.products.index'))
        ->post(route('admin.products.store'), [
            'name' => 'Sản phẩm sai loại',
            'product_title' => 'Loại không hợp lệ',
            'category_id' => $parent->id,
            'subcategory_id' => $child->id,
            'tag' => 2,
            'price' => 1500000,
            'description' => 'Mô tả',
            'images' => [],
        ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHasErrors('tag');
});

test('products can be deleted', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    $product = Product::create([
        'name' => 'Sản phẩm cần xóa',
        'category_id' => $parent->id,
        'subcategory_id' => $child->id,
        'description' => 'Mô tả sản phẩm',
        'price' => 100000,
        'quantity' => 0,
    ]);

    $response = $this->delete(route('admin.products.destroy', $product));

    $response->assertRedirect(route('admin.products.index'));
    $this->assertDatabaseMissing('products', ['id' => $product->id]);
});

test('categories have children and child categories have products', function () {
    $parent = Category::factory()->create(['name' => 'Ariston']);
    $child = Category::factory()->create([
        'name' => 'Bình nước nóng trực tiếp',
        'parent_id' => $parent->id,
    ]);
    $product = Product::create([
        'name' => 'Bình nóng lạnh',
        'category_id' => $parent->id,
        'subcategory_id' => $child->id,
        'description' => 'Mô tả',
        'price' => 100000,
        'quantity' => 0,
    ]);

    expect($parent->children()->first()->is($child))->toBeTrue()
        ->and($child->products()->first()->is($product))->toBeTrue()
        ->and($product->category()->first()->is($parent))->toBeTrue()
        ->and($product->subcategory()->first()->is($child))->toBeTrue();
});

test('deleting a product removes its image rows and stored files', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    Storage::disk('public')->put('products/a.png', 'x');
    $product = Product::create([
        'name' => 'Sản phẩm',
        'category_id' => $parent->id,
        'subcategory_id' => $child->id,
        'description' => 'Mô tả',
        'price' => 1,
        'quantity' => 0,
    ]);
    $product->syncImagePaths(['products/a.png']);

    $this->delete(route('admin.products.destroy', $product));

    $this->assertDatabaseCount('images', 0);
    Storage::disk('public')->assertMissing('products/a.png');
});

test('admins can quickly toggle whether a product is featured', function () {
    $parent = Category::factory()->create(['name' => 'Ariston']);
    $child = Category::factory()->create([
        'name' => 'Bình nước nóng gián tiếp',
        'parent_id' => $parent->id,
    ]);
    $product = Product::query()->create([
        'name' => 'Ariston Quick Toggle Test',
        'product_title' => 'Sản phẩm kiểm thử nổi bật',
        'category_id' => $parent->id,
        'subcategory_id' => $child->id,
        'tag' => Product::TAG_REGULAR,
        'price' => 3500000,
        'quantity' => 0,
        'description' => 'Mô tả kiểm thử.',
    ]);

    $this->patch(route('admin.products.toggle-featured', $product))
        ->assertRedirect(route('admin.products.index'));

    expect((int) $product->fresh()->tag)->toBe(Product::TAG_FEATURED);

    $this->patch(route('admin.products.toggle-featured', $product))
        ->assertRedirect(route('admin.products.index'));

    expect((int) $product->fresh()->tag)->toBe(Product::TAG_REGULAR);
});
