<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ép root URL về http://localhost khi test trên môi trường Laragon subfolder (/DOAN2026/public)
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    /**
     * Chặn chạy RefreshDatabase nếu môi trường không phải sqlite :memory:.
     */
    protected function beforeRefreshingDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
        ) {
            $this->fail('Từ chối chạy test vì database không phải môi trường sqlite :memory: độc lập.');
        }
    }

    private function createUser(string $role = 'admin', bool $isActive = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function createCategory(string $name = 'Điện thoại'): Category
    {
        return Category::firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'description' => 'Danh mục test']
        );
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = $this->createCategory();
        $name = $overrides['name'] ?? 'iPhone 16 Pro';

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . uniqid(),
            'price' => 25000000,
            'status' => 'active',
        ], $overrides));
    }

    private function validPayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'name' => 'MacBook Pro M4',
            'category_id' => $category->id,
            'price' => 45000000,
            'cost_price' => 38000000,
            'stock_quantity' => 15,
            'description' => 'Mô tả sản phẩm test',
            'status' => 'active',
        ], $overrides);
    }

    public function test_migration_sets_default_stock_quantity_to_zero(): void
    {
        $product = $this->createProduct(['name' => 'Sản phẩm mặc định']);
        $product->refresh();

        $this->assertSame(0, $product->stock_quantity);
        $this->assertFalse($product->isInStock());
    }

    public function test_admin_can_create_product_with_valid_stock_and_zero_stock(): void
    {
        $admin = $this->createUser('admin');
        $category = $this->createCategory();

        // Tạo với tồn kho > 0
        $this->actingAs($admin)
            ->post(route('products.store'), $this->validPayload($category, [
                'name' => 'Tai nghe AirPods Pro',
                'stock_quantity' => 25,
            ]))
            ->assertRedirect(route('products.index'));

        $product1 = Product::where('name', 'Tai nghe AirPods Pro')->firstOrFail();
        $this->assertSame(25, $product1->stock_quantity);
        $this->assertTrue($product1->isInStock());

        // Tạo với tồn kho = 0
        $this->actingAs($admin)
            ->post(route('products.store'), $this->validPayload($category, [
                'name' => 'Sạc nhanh 20W',
                'stock_quantity' => 0,
            ]))
            ->assertRedirect(route('products.index'));

        $product2 = Product::where('name', 'Sạc nhanh 20W')->firstOrFail();
        $this->assertSame(0, $product2->stock_quantity);
        $this->assertFalse($product2->isInStock());
    }

    public function test_admin_can_update_stock_without_losing_image_specifications_or_changing_status(): void
    {
        $admin = $this->createUser('admin');
        $category = $this->createCategory();
        $product = $this->createProduct([
            'category_id' => $category->id,
            'name' => 'iPad Pro M4',
            'image' => 'products/sample-keep.jpg',
            'stock_quantity' => 10,
            'status' => 'active',
        ]);
        $product->specifications()->create(['key' => 'Màn hình', 'value' => '13 inch OLED']);

        // Giảm tồn kho về 0 -> giữ ảnh, giữ thông số, KHÔNG tự chuyển active sang inactive
        $this->actingAs($admin)
            ->put(route('products.update', $product), $this->validPayload($category, [
                'name' => 'iPad Pro M4',
                'stock_quantity' => 0,
                'status' => 'active',
            ]))
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame(0, $product->stock_quantity);
        $this->assertSame('active', $product->status);
        $this->assertSame('products/sample-keep.jpg', $product->image);
        $this->assertSame(1, $product->specifications()->count());

        // Chuyển inactive rồi tăng tồn kho > 0 -> KHÔNG tự chuyển inactive sang active
        $product->update(['status' => 'inactive']);

        $this->actingAs($admin)
            ->put(route('products.update', $product), $this->validPayload($category, [
                'name' => 'iPad Pro M4',
                'stock_quantity' => 50,
                'status' => 'inactive',
            ]))
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame(50, $product->stock_quantity);
        $this->assertSame('inactive', $product->status);
        $this->assertSame('products/sample-keep.jpg', $product->image);
        $this->assertSame(1, $product->specifications()->count());
    }

    public function test_invalid_stock_quantity_values_are_rejected_without_500_on_form_render(): void
    {
        $admin = $this->createUser('admin');
        $category = $this->createCategory();
        $product = $this->createProduct(['category_id' => $category->id, 'stock_quantity' => 5]);

        $invalidValues = [
            -1,             // số âm
            1.5,            // số thập phân
            '10.25',        // chuỗi thập phân
            'abc',          // chữ
            '',             // bỏ trống
            2147483648,     // vượt quá max 2147483647
            ['10'],         // dữ liệu dạng mảng
        ];

        foreach ($invalidValues as $invalid) {
            // Store bị từ chối
            $this->actingAs($admin)
                ->from(route('products.create'))
                ->post(route('products.store'), $this->validPayload($category, [
                    'stock_quantity' => $invalid,
                ]))
                ->assertRedirect(route('products.create'))
                ->assertSessionHasErrors('stock_quantity');

            // Render lại form create không bị HTTP 500
            $this->actingAs($admin)
                ->get(route('products.create'))
                ->assertStatus(200);

            // Update bị từ chối
            $this->actingAs($admin)
                ->from(route('products.edit', $product))
                ->put(route('products.update', $product), $this->validPayload($category, [
                    'name' => $product->name,
                    'stock_quantity' => $invalid,
                ]))
                ->assertRedirect(route('products.edit', $product))
                ->assertSessionHasErrors('stock_quantity');

            // Render lại form edit không bị HTTP 500
            $this->actingAs($admin)
                ->get(route('products.edit', $product))
                ->assertStatus(200);
        }

        // Chỉ có 1 sản phẩm gốc ban đầu và tồn kho không bị thay đổi
        $this->assertSame(1, Product::count());
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_employee_can_manage_stock_quantity(): void
    {
        $employee = $this->createUser('employee');
        $category = $this->createCategory();

        $this->actingAs($employee)
            ->post(route('products.store'), $this->validPayload($category, [
                'name' => 'Chuột Logitech MX',
                'stock_quantity' => 30,
            ]))
            ->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Chuột Logitech MX')->firstOrFail();
        $this->assertSame(30, $product->stock_quantity);

        $this->actingAs($employee)
            ->put(route('products.update', $product), $this->validPayload($category, [
                'name' => 'Chuột Logitech MX',
                'stock_quantity' => 12,
            ]))
            ->assertRedirect(route('products.index'));

        $this->assertSame(12, $product->fresh()->stock_quantity);
    }

    public function test_guest_and_customer_cannot_access_product_management_routes(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct(['category_id' => $category->id, 'stock_quantity' => 5]);

        // Guest -> chuyển về login
        $this->get(route('products.index'))->assertRedirect(route('login'));
        $this->get(route('products.create'))->assertRedirect(route('login'));
        $this->post(route('products.store'), $this->validPayload($category))->assertRedirect(route('login'));
        $this->put(route('products.update', $product), $this->validPayload($category))->assertRedirect(route('login'));

        // Customer -> HTTP 403
        $customer = $this->createUser('customer');
        $this->actingAs($customer)->get(route('products.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('products.create'))->assertStatus(403);
        $this->actingAs($customer)->post(route('products.store'), $this->validPayload($category))->assertStatus(403);
        $this->actingAs($customer)->put(route('products.update', $product), $this->validPayload($category))->assertStatus(403);

        $this->assertSame(1, Product::count());
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_index_and_show_pages_display_stock_quantity_and_availability_status(): void
    {
        $admin = $this->createUser('admin');
        $inStock = $this->createProduct(['name' => 'Sản phẩm còn hàng', 'stock_quantity' => 18]);
        $outOfStock = $this->createProduct(['name' => 'Sản phẩm hết hàng', 'stock_quantity' => 0]);

        // Trang danh sách hiển thị cả tồn kho và badge còn hàng / hết hàng
        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('Tồn kho')
            ->assertSee('18')
            ->assertSee('Còn hàng')
            ->assertSee('Hết hàng');

        // Trang chi tiết sản phẩm còn hàng
        $this->actingAs($admin)
            ->get(route('products.show', $inStock))
            ->assertStatus(200)
            ->assertSee('Tồn kho')
            ->assertSee('18')
            ->assertSee('Còn hàng');

        // Trang chi tiết sản phẩm hết hàng
        $this->actingAs($admin)
            ->get(route('products.show', $outOfStock))
            ->assertStatus(200)
            ->assertSee('Tồn kho')
            ->assertSee('0')
            ->assertSee('Hết hàng');
    }
}
