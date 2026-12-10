<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Specification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SpecificationCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Khi chạy trên Laragon subfolder (/DOAN2026/public), ép root URL trong test về http://localhost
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

    private function createProduct(string $name = 'iPhone 16 Pro'): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'dien-thoai'],
            ['name' => 'Điện thoại', 'description' => 'Danh mục test']
        );

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name) . '-' . uniqid(),
            'price' => 25000000,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_view_product_with_and_without_specifications(): void
    {
        $admin = $this->createUser('admin');
        $product = $this->createProduct('MacBook Air M3');

        // Sản phẩm chưa có thông số vẫn hiển thị bình thường
        $this->actingAs($admin)
            ->get(route('products.show', $product))
            ->assertStatus(200)
            ->assertSee('MacBook Air M3')
            ->assertSee('Chưa có thông số kỹ thuật nào cho sản phẩm này.');

        // Sau khi có thông số -> hiển thị trong bảng
        $product->specifications()->create(['key' => 'RAM', 'value' => '16GB']);

        $this->actingAs($admin)
            ->get(route('products.show', $product))
            ->assertStatus(200)
            ->assertSee('RAM')
            ->assertSee('16GB');
    }

    public function test_admin_can_create_edit_and_delete_specification(): void
    {
        $admin = $this->createUser('admin');
        $product = $this->createProduct();

        // Mở form thêm
        $this->actingAs($admin)
            ->get(route('products.specifications.create', $product))
            ->assertStatus(200)
            ->assertSee($product->name);

        // Thêm thông số (có khoảng trắng đầu/cuối để kiểm tra trim)
        $this->actingAs($admin)
            ->post(route('products.specifications.store', $product), [
                'key' => '  CPU  ',
                'value' => '  Apple A18 Pro  ',
            ])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('success');

        $spec = Specification::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('CPU', $spec->key);
        $this->assertSame('Apple A18 Pro', $spec->value);

        // Mở form sửa
        $this->actingAs($admin)
            ->get(route('products.specifications.edit', [$product, $spec]))
            ->assertStatus(200)
            ->assertSee('CPU');

        // Sửa thông số
        $this->actingAs($admin)
            ->put(route('products.specifications.update', [$product, $spec]), [
                'key' => 'Chip xử lý',
                'value' => 'A18 Pro 6 nhân',
            ])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('success');

        $spec->refresh();
        $this->assertSame('Chip xử lý', $spec->key);
        $this->assertSame('A18 Pro 6 nhân', $spec->value);

        // Xóa thông số
        $this->actingAs($admin)
            ->delete(route('products.specifications.destroy', [$product, $spec]))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('success');

        $this->assertNull(Specification::find($spec->id));
    }

    public function test_employee_can_crud_specifications(): void
    {
        $employee = $this->createUser('employee');
        $product = $this->createProduct();

        $this->actingAs($employee)
            ->get(route('products.specifications.create', $product))
            ->assertStatus(200);

        $this->actingAs($employee)
            ->post(route('products.specifications.store', $product), [
                'key' => 'Màn hình',
                'value' => '6.3 inch OLED',
            ])
            ->assertRedirect(route('products.show', $product));

        $spec = Specification::where('product_id', $product->id)->firstOrFail();

        $this->actingAs($employee)
            ->put(route('products.specifications.update', [$product, $spec]), [
                'key' => 'Màn hình',
                'value' => '6.3 inch LTPO OLED',
            ])
            ->assertRedirect(route('products.show', $product));

        $this->assertSame('6.3 inch LTPO OLED', $spec->fresh()->value);

        $this->actingAs($employee)
            ->delete(route('products.specifications.destroy', [$product, $spec]))
            ->assertRedirect(route('products.show', $product));

        $this->assertSame(0, Specification::count());
    }

    public function test_guest_and_customer_cannot_access_specification_routes(): void
    {
        $product = $this->createProduct();
        $spec = $product->specifications()->create(['key' => 'RAM', 'value' => '8GB']);

        $getRoutes = [
            route('products.specifications.create', $product),
            route('products.specifications.edit', [$product, $spec]),
        ];

        // Guest -> chuyển về login
        foreach ($getRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->post(route('products.specifications.store', $product), ['key' => 'Pin', 'value' => '4000mAh'])
            ->assertRedirect(route('login'));
        $this->put(route('products.specifications.update', [$product, $spec]), ['key' => 'RAM', 'value' => '16GB'])
            ->assertRedirect(route('login'));
        $this->delete(route('products.specifications.destroy', [$product, $spec]))
            ->assertRedirect(route('login'));

        // Customer -> HTTP 403
        $customer = $this->createUser('customer');
        foreach ($getRoutes as $url) {
            $this->actingAs($customer)->get($url)->assertStatus(403);
        }
        $this->actingAs($customer)
            ->post(route('products.specifications.store', $product), ['key' => 'Pin', 'value' => '4000mAh'])
            ->assertStatus(403);
        $this->actingAs($customer)
            ->put(route('products.specifications.update', [$product, $spec]), ['key' => 'RAM', 'value' => '16GB'])
            ->assertStatus(403);
        $this->actingAs($customer)
            ->delete(route('products.specifications.destroy', [$product, $spec]))
            ->assertStatus(403);

        $this->assertSame(1, Specification::count());
    }

    public function test_locked_user_cannot_manage_specifications(): void
    {
        $employee = $this->createUser('employee', false);
        $product = $this->createProduct();

        $response = $this->actingAs($employee)
            ->post(route('products.specifications.store', $product), [
                'key' => 'RAM',
                'value' => '8GB',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertSame(0, Specification::count());
    }

    public function test_validation_rejects_empty_and_over_255_chars(): void
    {
        $admin = $this->createUser('admin');
        $product = $this->createProduct();

        // Trống key và value
        $this->actingAs($admin)
            ->from(route('products.specifications.create', $product))
            ->post(route('products.specifications.store', $product), [
                'key' => '   ',
                'value' => '',
            ])
            ->assertRedirect(route('products.specifications.create', $product))
            ->assertSessionHasErrors(['key', 'value']);

        // Vượt quá 255 ký tự
        $longText = str_repeat('a', 256);
        $this->actingAs($admin)
            ->from(route('products.specifications.create', $product))
            ->post(route('products.specifications.store', $product), [
                'key' => $longText,
                'value' => $longText,
            ])
            ->assertRedirect(route('products.specifications.create', $product))
            ->assertSessionHasErrors(['key', 'value']);

        $this->assertSame(0, Specification::count());
    }

    public function test_unique_key_per_product_rules_on_store_and_update(): void
    {
        $admin = $this->createUser('admin');
        $productA = $this->createProduct('Sản phẩm A');
        $productB = $this->createProduct('Sản phẩm B');

        $specA1 = $productA->specifications()->create(['key' => 'RAM', 'value' => '8GB']);
        $specA2 = $productA->specifications()->create(['key' => 'ROM', 'value' => '256GB']);

        // Trùng key trong cùng sản phẩm A -> từ chối
        $this->actingAs($admin)
            ->from(route('products.specifications.create', $productA))
            ->post(route('products.specifications.store', $productA), [
                'key' => 'RAM',
                'value' => '16GB',
            ])
            ->assertRedirect(route('products.specifications.create', $productA))
            ->assertSessionHasErrors('key');

        // Hai sản phẩm khác nhau được phép có cùng tên thông số
        $this->actingAs($admin)
            ->post(route('products.specifications.store', $productB), [
                'key' => 'RAM',
                'value' => '16GB',
            ])
            ->assertRedirect(route('products.show', $productB));

        $this->assertSame(3, Specification::count());

        // Update giữ nguyên key của chính nó -> thành công
        $this->actingAs($admin)
            ->put(route('products.specifications.update', [$productA, $specA1]), [
                'key' => 'RAM',
                'value' => '12GB',
            ])
            ->assertRedirect(route('products.show', $productA));

        $this->assertSame('12GB', $specA1->fresh()->value);

        // Update thành key đã tồn tại ở thông số khác cùng sản phẩm A -> từ chối
        $this->actingAs($admin)
            ->from(route('products.specifications.edit', [$productA, $specA2]))
            ->put(route('products.specifications.update', [$productA, $specA2]), [
                'key' => 'RAM',
                'value' => '512GB',
            ])
            ->assertRedirect(route('products.specifications.edit', [$productA, $specA2]))
            ->assertSessionHasErrors('key');

        $this->assertSame('ROM', $specA2->fresh()->key);
    }

    public function test_cannot_edit_or_delete_specification_of_another_product(): void
    {
        $admin = $this->createUser('admin');
        $productA = $this->createProduct('Sản phẩm A');
        $productB = $this->createProduct('Sản phẩm B');
        $specB = $productB->specifications()->create(['key' => 'Pin', 'value' => '5000mAh']);

        // Dùng URL sản phẩm A để truy cập thông số thuộc sản phẩm B -> 404
        $this->actingAs($admin)
            ->get(route('products.specifications.edit', [$productA, $specB]))
            ->assertStatus(404);

        $this->actingAs($admin)
            ->put(route('products.specifications.update', [$productA, $specB]), [
                'key' => 'Pin mới',
                'value' => '6000mAh',
            ])
            ->assertStatus(404);

        $this->actingAs($admin)
            ->delete(route('products.specifications.destroy', [$productA, $specB]))
            ->assertStatus(404);

        $specB->refresh();
        $this->assertSame($productB->id, $specB->product_id);
        $this->assertSame('Pin', $specB->key);
    }

    public function test_forged_product_id_in_request_cannot_change_spec_owner(): void
    {
        $admin = $this->createUser('admin');
        $productA = $this->createProduct('Sản phẩm A');
        $productB = $this->createProduct('Sản phẩm B');

        // Giả mạo product_id khi tạo mới
        $this->actingAs($admin)
            ->post(route('products.specifications.store', $productA), [
                'product_id' => $productB->id,
                'key' => 'Camera',
                'value' => '48MP',
            ])
            ->assertRedirect(route('products.show', $productA));

        $spec = Specification::where('key', 'Camera')->firstOrFail();
        $this->assertSame($productA->id, $spec->product_id);

        // Giả mạo product_id khi cập nhật
        $this->actingAs($admin)
            ->put(route('products.specifications.update', [$productA, $spec]), [
                'product_id' => $productB->id,
                'key' => 'Camera',
                'value' => '50MP',
            ])
            ->assertRedirect(route('products.show', $productA));

        $spec->refresh();
        $this->assertSame($productA->id, $spec->product_id);
        $this->assertSame('50MP', $spec->value);
    }

    public function test_array_key_or_value_is_rejected_without_500_on_form_render(): void
    {
        $admin = $this->createUser('admin');
        $product = $this->createProduct();
        $spec = $product->specifications()->create(['key' => 'RAM', 'value' => '8GB']);

        // Store với key dạng array
        $this->actingAs($admin)
            ->from(route('products.specifications.create', $product))
            ->post(route('products.specifications.store', $product), [
                'key' => ['RAM'],
                'value' => '16GB',
            ])
            ->assertRedirect(route('products.specifications.create', $product))
            ->assertSessionHasErrors('key');

        // Render lại form create không bị HTTP 500
        $this->actingAs($admin)
            ->get(route('products.specifications.create', $product))
            ->assertStatus(200);

        // Update với value dạng array
        $this->actingAs($admin)
            ->from(route('products.specifications.edit', [$product, $spec]))
            ->put(route('products.specifications.update', [$product, $spec]), [
                'key' => 'RAM',
                'value' => ['16GB'],
            ])
            ->assertRedirect(route('products.specifications.edit', [$product, $spec]))
            ->assertSessionHasErrors('value');

        // Render lại form edit không bị HTTP 500
        $this->actingAs($admin)
            ->get(route('products.specifications.edit', [$product, $spec]))
            ->assertStatus(200);
    }

    public function test_specifications_are_cascade_deleted_when_product_is_deleted(): void
    {
        $admin = $this->createUser('admin');
        $product = $this->createProduct('Sản phẩm sẽ xóa');
        $product->specifications()->create(['key' => 'RAM', 'value' => '8GB']);
        $product->specifications()->create(['key' => 'Pin', 'value' => '4500mAh']);

        $this->assertSame(2, Specification::where('product_id', $product->id)->count());

        $this->actingAs($admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertNull(Product::find($product->id));
        $this->assertSame(0, Specification::where('product_id', $product->id)->count());
    }
}
