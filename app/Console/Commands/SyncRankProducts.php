<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\RankCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyncRankProducts extends Command
{
    protected $signature = 'ranks:sync';

    protected $description = 'Masukkan/perbarui produk rank (Knight s/d King) dari config/ranks.php ke database';

    /**
     * Upsert produk rank berdasarkan rank_name (group LuckPerms). Cuma
     * menyentuh produk rank yang ada di config/ranks.php beserta durasi
     * Permanen/7 Hari-nya; produk lain gak diubah sama sekali.
     */
    public function handle(RankCatalog $catalog): int
    {
        $errors = $catalog->priceErrors();

        if ($errors !== []) {
            $this->error('Rank belum di-sync. Perbaiki harga di config/ranks.php dulu:');
            foreach ($errors as $error) {
                $this->line("  - {$error}");
            }

            return self::FAILURE;
        }

        $rows = DB::transaction(function () use ($catalog) {
            $category = $this->findOrCreateCategory($catalog->categoryName());
            $nextSortOrder = (int) (Product::max('sort_order') ?? 0) + 1;
            $previousSortOrder = null;
            $rows = [];

            foreach ($catalog->ranks() as $rankName => $rank) {
                $product = Product::firstOrNew(['rank_name' => $rankName]);
                $isNew = ! $product->exists;

                if ($isNew) {
                    $product->sort_order = $nextSortOrder++;
                } elseif ($previousSortOrder !== null && $product->sort_order <= $previousSortOrder) {
                    // Sistem upgrade & blokir downgrade membandingkan
                    // sort_order, jadi tier lebih tinggi wajib lebih besar.
                    $product->sort_order = $previousSortOrder + 1;
                }

                $product->fill([
                    'name' => $rank['name'],
                    'description' => $rank['description'],
                    'category_id' => $category->id,
                    'price' => null,
                    'commands' => [],
                    'features' => $catalog->featuresFor($rank),
                    'color' => $rank['color'],
                    'requires_nickname' => false,
                    'is_active' => true,
                ])->save();

                $previousSortOrder = $product->sort_order;

                foreach ($catalog->durations() as $durationKey => $duration) {
                    $query = $duration['days'] === null
                        ? $product->durations()->whereNull('days')
                        : $product->durations()->where('days', $duration['days']);

                    $attributes = [
                        'label' => $duration['label'],
                        'price' => $rank['prices'][$durationKey],
                        'sort_order' => $duration['sort_order'],
                    ];

                    if ($existing = $query->first()) {
                        $existing->update($attributes);
                    } else {
                        // commands kosong = pakai command LuckPerms otomatis
                        // dari rank_name (parent set / parent addtemp).
                        $product->durations()->create([...$attributes, 'days' => $duration['days'], 'commands' => []]);
                    }
                }

                $prices = collect($catalog->durations())
                    ->map(fn (array $duration, string $key) => "{$duration['label']} Rp ".number_format($rank['prices'][$key], 0, ',', '.'))
                    ->implode(', ');

                $rows[] = ["Tier {$rank['tier']}", $rank['name'], $rankName, $prices, $isNew ? 'dibuat' : 'diperbarui'];
            }

            return $rows;
        });

        $this->table(['Tier', 'Rank', 'Group LuckPerms', 'Harga', 'Status'], $rows);
        $this->info('Rank berhasil di-sync ke Store.');

        return self::SUCCESS;
    }

    private function findOrCreateCategory(string $name): Category
    {
        $existing = Category::where('slug', Str::slug($name))->first();

        if ($existing) {
            return $existing;
        }

        return Category::create([
            'name' => $name,
            'sort_order' => (int) (Category::max('sort_order') ?? 0) + 1,
        ]);
    }
}
