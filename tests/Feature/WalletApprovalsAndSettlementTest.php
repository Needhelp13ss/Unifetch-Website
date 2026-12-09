<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WalletRequest;
use App\Support\Wallet;
use Database\Seeders\AdminSeeder;
use Database\Seeders\ShopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WalletApprovalsAndSettlementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ShopSeeder::class);
        $this->seed(AdminSeeder::class);
        Storage::fake();
        $this->admin = User::where('role', 'admin')->firstOrFail();
    }

    private function shopUser(): User
    {
        $u = User::factory()->create(['email' => 'seller@example.com']);
        $u->forceFill(['role' => 'shop', 'vendor_id' => Vendor::firstOrFail()->id])->save();

        return $u;
    }

    private function deliver(User $customer, User $runner, string $pay): Order
    {
        $item = CartItem::create(['user_id' => $customer->id, 'product_id' => Product::first()->id, 'quantity' => 2]);
        $this->actingAs($customer)->post('/orders', ['items' => [$item->id], 'location_id' => 1, 'payment_method' => $pay])->assertRedirect();
        $o = Order::latest('id')->firstOrFail();
        $photo = fn () => ['photo' => UploadedFile::fake()->image('p.jpg')];
        $runner->refresh();
        $this->actingAs($runner)->post("/jobs/{$o->id}/accept");
        $this->actingAs($runner)->post("/jobs/{$o->id}/start", $photo());
        $this->actingAs($runner)->post("/jobs/{$o->id}/complete", $photo());

        return $o->fresh();
    }

    // ---------- settlement ----------

    public function test_wallet_order_pays_shop_runner_and_admin_when_delivered(): void
    {
        $shop = $this->shopUser();
        $customer = User::factory()->create();
        Wallet::credit($customer, 1000, 'topup', 'test');
        $runner = User::factory()->runner()->create();

        $o = $this->deliver($customer, $runner, 'wallet');
        $this->assertSame('delivered', $o->status);

        $items = (float) $o->items->sum(fn ($i) => $i->line_total);
        $this->assertEquals($items, $shop->fresh()->wallet_balance);                 // the shop gets its items
        $this->assertEquals($o->delivery_fee, $runner->fresh()->wallet_balance);     // the runner gets the runner fee
        $this->assertEquals(5, $this->admin->fresh()->wallet_balance);               // the admin gets the transaction fee
        $this->assertEquals(1000 - $o->total, $customer->fresh()->wallet_balance);
        // all the money is accounted for
        $this->assertEquals((float) $o->total, $items + (float) $o->delivery_fee + 5);
    }

    public function test_cash_order_runner_hands_items_and_fee_to_the_wallets(): void
    {
        $shop = $this->shopUser();
        $customer = User::factory()->create();
        $runner = User::factory()->runner()->create(['wallet_balance' => 1000]);

        $o = $this->deliver($customer, $runner, 'cod');
        $items = (float) $o->items->sum(fn ($i) => $i->line_total);

        $this->assertEquals($items, $shop->fresh()->wallet_balance);
        $this->assertEquals(5, $this->admin->fresh()->wallet_balance);
        // the runner collected the total in cash and keeps the runner fee: items + fee go out of the wallet
        $this->assertEquals(1000 - $items - 5, $runner->fresh()->wallet_balance);
        $this->assertTrue($this->admin->walletTransactions()->where('type', 'fee')->exists());
    }

    public function test_a_shop_without_an_account_is_held_by_the_admin(): void
    {
        $customer = User::factory()->create();
        Wallet::credit($customer, 1000, 'topup', 'test');
        $o = $this->deliver($customer, User::factory()->runner()->create(), 'wallet');

        $items = (float) $o->items->sum(fn ($i) => $i->line_total);
        $this->assertEquals($items + 5, $this->admin->fresh()->wallet_balance);
        $this->assertTrue($this->admin->walletTransactions()->where('description', 'like', 'Held for%')->exists());
    }

    public function test_old_orders_without_a_fee_do_not_show_a_zero_fee_line(): void
    {
        $customer = User::factory()->create();
        Wallet::credit($customer, 1000, 'topup', 'test');
        $item = CartItem::create(['user_id' => $customer->id, 'product_id' => Product::first()->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/orders', ['items' => [$item->id], 'location_id' => 1, 'payment_method' => 'wallet']);
        $o = Order::firstOrFail();

        $this->actingAs($customer)->get("/orders/{$o->id}")->assertSee('Transaction fee')->assertDontSee('Service fee');
        $o->update(['service_fee' => 0]);
        $this->actingAs($customer)->get("/orders/{$o->id}")->assertDontSee('Transaction fee');
    }

    // ---------- admin approval of top-ups and cash-outs ----------

    public function test_topup_is_added_only_after_the_admin_approves(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 300, 'payment_method' => 'qr_ph']);
        $req = WalletRequest::firstOrFail();
        $this->assertSame('pending', $req->status);
        $this->assertEquals(0, $user->fresh()->wallet_balance);

        // customers can't approve; the admin page lists it
        $this->actingAs($user)->patch("/admin/wallet/requests/{$req->id}/approve")->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/wallet')->assertOk()->assertSee($user->name)->assertSee('₱300');

        $this->actingAs($this->admin)->patch("/admin/wallet/requests/{$req->id}/approve")->assertSessionHas('success');
        $this->assertEquals(300, $user->fresh()->wallet_balance);
        $this->assertSame('approved', $req->fresh()->status);

        // approving twice never adds the money twice
        $this->actingAs($this->admin)->patch("/admin/wallet/requests/{$req->id}/approve")->assertSessionHas('error');
        $this->assertEquals(300, $user->fresh()->wallet_balance);
    }

    public function test_rejected_topup_adds_nothing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/wallet/topup', ['amount' => 300, 'payment_method' => 'gcash']);
        $req = WalletRequest::firstOrFail();
        $this->actingAs($this->admin)->patch("/admin/wallet/requests/{$req->id}/reject")->assertSessionHas('success');
        $this->assertEquals(0, $user->fresh()->wallet_balance);
        $this->assertSame('rejected', $req->fresh()->status);
    }

    public function test_cashout_is_held_then_approved_or_returned_when_rejected(): void
    {
        $user = User::factory()->create();
        Wallet::credit($user, 500, 'topup', 'test');
        $send = fn ($amt) => $this->actingAs($user->fresh())->post('/wallet/cashout', ['cashout_amount' => $amt, 'cashout_method' => 'gcash', 'account_details' => '09171234567']);

        $send(1000)->assertSessionHasErrors('cashout_amount'); // more than the balance
        $send(200)->assertSessionHas('success');
        $this->assertEquals(300, $user->fresh()->wallet_balance); // held right away
        $first = WalletRequest::firstOrFail();

        $this->actingAs($this->admin)->patch("/admin/wallet/requests/{$first->id}/approve");
        $this->assertEquals(300, $user->fresh()->wallet_balance); // approved: stays paid out

        $send(100);
        $second = WalletRequest::latest('id')->firstOrFail();
        $this->assertEquals(200, $user->fresh()->wallet_balance);
        $this->actingAs($this->admin)->patch("/admin/wallet/requests/{$second->id}/reject");
        $this->assertEquals(300, $user->fresh()->wallet_balance); // rejected: money returned
    }

    public function test_wallet_actions_need_login(): void
    {
        $this->post('/wallet/cashout', ['cashout_amount' => 100])->assertRedirect('/login');
        $this->post('/wallet/topup', ['amount' => 100])->assertRedirect('/login');
    }

    public function test_admin_wallet_and_withdraw(): void
    {
        Wallet::credit($this->admin, 50, 'fee', 'test');
        $this->actingAs($this->admin)->get('/admin/wallet')->assertOk()->assertSee('Transaction fees earned');
        $this->actingAs($this->admin)->post('/admin/wallet/withdraw', ['amount' => 500])->assertSessionHasErrors('amount');
        $this->actingAs($this->admin)->post('/admin/wallet/withdraw', ['amount' => 20])->assertSessionHasNoErrors();
        $this->assertEquals(30, $this->admin->fresh()->wallet_balance);
        $this->actingAs(User::factory()->create())->get('/admin/wallet')->assertForbidden();
    }

    // ---------- shop wallet ----------

    public function test_shop_wallet_shows_sales_and_cashout_needs_approval(): void
    {
        $shop = $this->shopUser();
        Wallet::credit($shop, 300, 'sale', 'Sale: test');

        $this->actingAs($shop)->get('/shop/wallet')->assertOk()->assertSee('Shop wallet')->assertSee('₱300');
        $this->actingAs($shop)->post('/shop/wallet/cashout', ['amount' => 100, 'method' => 'gcash', 'account' => '0917'])->assertSessionHas('success');
        $this->assertEquals(200, $shop->fresh()->wallet_balance);
        $this->actingAs($shop)->post('/shop/wallet/cashout', ['amount' => 900, 'method' => 'gcash', 'account' => '0917'])->assertSessionHasErrors('amount');

        $req = WalletRequest::firstOrFail();
        $this->actingAs($this->admin)->patch("/admin/wallet/requests/{$req->id}/reject");
        $this->assertEquals(300, $shop->fresh()->wallet_balance);

        // customers have no shop wallet
        $this->actingAs(User::factory()->create())->get('/shop/wallet')->assertForbidden();
    }

    // ---------- the single real store ----------

    public function test_seeder_puts_every_product_in_one_store(): void
    {
        $this->assertSame(1, Vendor::count());
        $this->assertSame("janle's store", Vendor::first()->name);
        $this->assertSame(26, Product::count());
        $this->seed(ShopSeeder::class); // running again doesn't duplicate
        $this->assertSame(26, Product::count());
    }

    // ---------- registration ----------

    public function test_runner_signs_up_with_the_portal_id_only(): void
    {
        $this->post('/register', [
            'first_name' => 'Run', 'last_name' => 'Ner', 'email' => 'r@example.com', 'password' => 'password1',
            'account_type' => 'runner', 'portal_id' => '2021-99999', 'course' => 'BSIT', 'year_level' => '2nd Year',
            'enrolled_confirmed' => 1, 'id_photo' => UploadedFile::fake()->image('id.jpg'),
        ])->assertSessionHasNoErrors();

        $u = User::where('email', 'r@example.com')->firstOrFail();
        $this->assertSame('2021-99999', $u->student_id);
        $this->assertSame('pending', $u->runner_status);

        // customers still need a student ID
        $this->post('/register', ['first_name' => 'C', 'last_name' => 'U', 'email' => 'c@example.com', 'password' => 'password1', 'account_type' => 'customer'])
            ->assertSessionHasErrors('student_id');
    }

    public function test_posted_errands_and_custom_orders_show_in_my_orders(): void
    {
        $u = User::factory()->create();
        $payload = ['errand_title' => 'Print my report', 'errand_details' => 'Print 5 pages', 'pickup_location' => 'Maria store',
            'location_id' => 1, 'fee' => 5, 'payment_method' => 'cod', 'errand_category' => 'Other'];
        $this->actingAs($u)->post('/errand-services', $payload)->assertSessionHasNoErrors();
        $this->actingAs($u)->post('/custom-order', ['errand_title' => 'Bring me a pen', 'errand_details' => 'Blue', 'location_id' => 1, 'fee' => 5, 'payment_method' => 'cod'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Order::count());
        $this->actingAs($u)->get('/orders')->assertOk()->assertSee('Print my report')->assertSee('Bring me a pen')->assertSee('Errand');
        $this->actingAs($u)->get('/history')->assertOk()->assertSee('Print my report');
    }
}
