<?php

namespace Tests\Feature;

use App\Models\Category;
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
        $this->assertSame([], $king->durations->first()->commands);
        $this->assertContains('Semua perintah Duke', $king->features);
        $this->assertContains('/enderchest: Buka ender chest dari mana saja', $king->features);
        $this->assertContains('/repair hand: Perbaiki item di tangan (cooldown 5 menit)', $king->features);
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
            ->assertSee('Catatan penting')
            ->assertSee('Rank permanen menggantikan rank sebelumnya.');
    }
}
