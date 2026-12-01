<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RankStoreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Isi semua harga rank di config dengan angka valid (naik per tier).
     */
    private function fillRankPrices(): void
    {
        $tier = 0;
        foreach (array_keys(config('ranks.ranks')) as $rankName) {
            $tier++;
            config([
                "ranks.ranks.{$rankName}.prices.permanent" => $tier * 100000,
                "ranks.ranks.{$rankName}.prices.7_days" => $tier * 10000,
            ]);
        }
    }

    public function test_sync_refuses_to_run_while_prices_are_placeholders_or_not_ascending(): void
    {
        config([
            'ranks.ranks.knight.prices.7_days' => '[HARGA]',
            'ranks.ranks.king.prices.permanent' => 70000,
        ]);

        $this->artisan('ranks:sync')
            ->expectsOutputToContain('Harga Knight (7 Hari) belum diisi.')
            ->expectsOutputToContain('Harga King (Permanen) Rp 70.000 harus lebih mahal dari Duke')
            ->assertFailed();

        $this->assertSame(0, Product::count());
    }

    public function test_sync_creates_rank_products_with_both_durations_in_tier_order(): void
    {
        $this->fillRankPrices();

        $this->artisan('ranks:sync')->assertSuccessful();

        $category = Category::where('slug', 'rank')->firstOrFail();
        $ranks = Product::with('durations')->where('category_id', $category->id)->orderBy('sort_order')->get();

        $this->assertSame(['knight', 'lord', 'paladin', 'duke', 'king'], $ranks->pluck('rank_name')->all());
        $this->assertSame(['Knight', 'Lord', 'Paladin', 'Duke', 'King'], $ranks->pluck('name')->all());

        $king = $ranks->last();
        $this->assertNull($king->price);
        $this->assertSame(500000, $king->durations->firstWhere('days', null)->price);
        $this->assertSame(50000, $king->durations->firstWhere('days', 7)->price);
        $this->assertSame(['global: lp user {uuid} parent set king'], $king->durations->firstWhere('days', null)->commands);
        $this->assertSame(['global: lp user {uuid} parent addtemp king 7d'], $king->durations->firstWhere('days', 7)->commands);
        $this->assertContains('Semua perintah Duke', $king->features);
        $this->assertContains('/enderchest: Buka ender chest dari mana saja', $king->features);
        $this->assertContains('/repair hand: Perbaiki item di tangan (cooldown 5 menit)', $king->features);
        $this->assertContains('Chest Shop: 20 toko (biasa 5)', $king->features);

        $knightFeatures = $ranks->first()->features;
        $this->assertContains('Chest Shop: 8 toko (biasa 5)', $knightFeatures);
        $this->assertEmpty(array_filter($knightFeatures, fn (string $feature) => str_starts_with($feature, '/tp')));
        $this->assertContains(
            '/tp <pemain>: Teleport langsung ke pemain lain tanpa perlu /tpa dan tanpa menunggu diterima',
            $ranks->firstWhere('rank_name', 'paladin')->features,
        );
    }

    public function test_rank_order_delivers_the_synced_luckperms_command(): void
    {
        $this->fillRankPrices();
        $this->artisan('ranks:sync')->assertSuccessful();

        $knight = Product::with('durations')->where('rank_name', 'knight')->firstOrFail();
        $sevenDays = $knight->durations->firstWhere('days', 7);

        $order = Order::factory()->create([
            'product_id' => $knight->id,
            'product_duration_id' => $sevenDays->id,
            'duration_label' => $sevenDays->label,
            'duration_days' => $sevenDays->days,
            'duration_commands' => $sevenDays->commands,
            'minecraft_username' => 'Steve',
            'minecraft_uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
        ]);

        $this->assertSame(
            ['global: lp user 069a79f4-44e9-4726-a5be-fca90e38aaf5 parent addtemp knight 7d'],
            $order->resolveCommands(),
        );
    }

    public function test_sync_is_idempotent_and_leaves_other_products_untouched(): void
    {
        $otherProduct = Product::factory()->create(['name' => 'Cosmetic Nick', 'price' => 15000, 'sort_order' => 1]);
        $this->fillRankPrices();

        $this->artisan('ranks:sync')->assertSuccessful();

        config(['ranks.ranks.knight.prices.permanent' => 55000]);
        $this->artisan('ranks:sync')->assertSuccessful();

        $this->assertSame(6, Product::count());
        $knight = Product::where('rank_name', 'knight')->firstOrFail();
        $this->assertCount(2, $knight->durations);
        $this->assertSame(55000, $knight->durations->firstWhere('days', null)->price);
        $this->assertEquals($otherProduct->only(['name', 'price', 'sort_order', 'commands']), $otherProduct->fresh()->only(['name', 'price', 'sort_order', 'commands']));
    }

    public function test_store_page_shows_rank_cards_comparison_table_and_notes(): void
    {
        $this->fillRankPrices();
        $this->artisan('ranks:sync')->assertSuccessful();

        $this->get(route('store'))
            ->assertOk()
            ->assertSeeInOrder(['Tier 1', 'Knight', 'Tier 5', 'King'])
            ->assertSee('Rp 100.000')
            ->assertSee('Semua perintah Paladin')
            ->assertSee('Isi kit mingguan')
            ->assertSee('Perbandingan Rank')
            ->assertSee('cooldown 10 menit')
            ->assertSeeInOrder(['Player Warp', 'Chest Shop', 'Pemain biasa: 5 toko', '8 toko', '10 toko', '13 toko', '16 toko', '20 toko', 'Claim tanah'])
            ->assertSee('/tp ke pemain')
            ->assertSee('/tp hanya bisa untuk pindah KE pemain lain.')
            ->assertSee('Catatan penting')
            ->assertSee('Rank permanen menggantikan rank sebelumnya.');
    }
}
