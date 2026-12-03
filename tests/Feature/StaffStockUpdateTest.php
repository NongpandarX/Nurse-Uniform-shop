<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockReason;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffStockUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected User $employee;
    protected User $admin;
    protected Branch $branchKkc;
    protected Branch $branchNma;
    protected ProductVariant $variantTop;
    protected ProductVariant $variantPants;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
        ]);

        $this->admin = User::where('role', Role::ADMIN)->first();
        $this->branchKkc = Branch::where('code', 'KKC')->first();
        $this->branchNma = Branch::where('code', 'NMA')->first();
        $this->employee = User::where('branch_id', $this->branchKkc->id)->where('role', Role::EMPLOYEE)->first();

        $this->variantTop = ProductVariant::where('sku', 'TOP-002-XL')->first();
        $this->variantPants = ProductVariant::where('sku', 'PANTS-024-NORMAL-L')->first();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/staff/stock')->assertRedirect('/login');
    }

    public function test_employee_and_admin_can_view_staff_stock_page(): void
    {
        $this->actingAs($this->employee)
            ->get('/staff/stock')
            ->assertOk()
            ->assertSee('สาขา' . $this->branchKkc->name)
            ->assertSee('รับสต็อกเข้าใหม่')
            ->assertSee('นับและตั้งยอดสต็อกจริง');

        $this->actingAs($this->admin)
            ->get('/staff/stock')
            ->assertOk();
    }

    public function test_employee_can_receive_new_stock_and_updates_database(): void
    {
        $stock = StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantTop->id],
            ['qty' => 5, 'min_qty' => 7]
        );

        $response = $this->actingAs($this->employee)->postJson('/staff/stock/update', [
            'branch_id' => $this->branchKkc->id,
            'variant_id' => $this->variantTop->id,
            'mode' => 'receive',
            'qty' => 10,
            'note' => 'รับของล็อตใหม่เข้าสาขา',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('qty_before', 5)
            ->assertJsonPath('qty_after', 15);

        $this->assertEquals(15, $stock->fresh()->qty);
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->branchKkc->id,
            'variant_id' => $this->variantTop->id,
            'reason' => StockReason::RECEIVE->value,
            'qty_before' => 5,
            'qty_change' => 10,
            'qty_after' => 15,
        ]);
    }

    public function test_employee_can_set_counted_stock_quantity(): void
    {
        $stock = StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantPants->id],
            ['qty' => 10, 'min_qty' => 5]
        );

        $response = $this->actingAs($this->employee)->postJson('/staff/stock/update', [
            'branch_id' => $this->branchKkc->id,
            'variant_id' => $this->variantPants->id,
            'mode' => 'count',
            'qty' => 12,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('qty_after', 12);

        $fresh = $stock->fresh();
        $this->assertEquals(12, $fresh->qty);
        $this->assertNotNull($fresh->last_counted_at);
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->branchKkc->id,
            'variant_id' => $this->variantPants->id,
            'reason' => StockReason::COUNT->value,
            'qty_change' => 2,
            'qty_after' => 12,
        ]);
    }

    public function test_employee_can_bulk_update_multiple_variants(): void
    {
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantTop->id],
            ['qty' => 3, 'min_qty' => 5]
        );
        StockLevel::withoutGlobalScopes()->updateOrCreate(
            ['branch_id' => $this->branchKkc->id, 'variant_id' => $this->variantPants->id],
            ['qty' => 4, 'min_qty' => 5]
        );

        $response = $this->actingAs($this->employee)->postJson('/staff/stock/bulk-update', [
            'branch_id' => $this->branchKkc->id,
            'mode' => 'receive',
            'items' => [
                ['variant_id' => $this->variantTop->id, 'qty' => 7],
                ['variant_id' => $this->variantPants->id, 'qty' => 6],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('updated_count', 2);

        $this->assertEquals(10, StockLevel::withoutGlobalScopes()->where('branch_id', $this->branchKkc->id)->where('variant_id', $this->variantTop->id)->value('qty'));
        $this->assertEquals(10, StockLevel::withoutGlobalScopes()->where('branch_id', $this->branchKkc->id)->where('variant_id', $this->variantPants->id)->value('qty'));
    }

    public function test_employee_cannot_update_stock_of_another_branch(): void
    {
        $response = $this->actingAs($this->employee)->postJson('/staff/stock/update', [
            'branch_id' => $this->branchNma->id,
            'variant_id' => $this->variantTop->id,
            'mode' => 'receive',
            'qty' => 5,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }
}
