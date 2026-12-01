<?php

namespace App\Services;

/**
 * Pembaca config/ranks.php. Dipakai bareng oleh command ranks:sync (isi
 * produk di database) dan halaman Store (kartu rank + tabel perbandingan),
 * supaya data rank cukup diedit di satu file.
 */
class RankCatalog
{
    public const PRICE_PLACEHOLDER = '[HARGA]';

    public const MINIMUM_PRICE = 1000;

    /**
     * Semua rank, urut dari tier terendah. "commands" sudah kumulatif
     * (termasuk perintah rank di bawahnya), "new_commands" cuma perintah
     * yang baru didapat di tier ini.
     *
     * @return array<string, array{
     *     key: string,
     *     name: string,
     *     tier: int,
     *     color: string,
     *     description: string,
     *     prices: array<string, int|string>,
     *     slots: array<string, int>,
     *     new_commands: array<string, true|string>,
     *     commands: array<string, true|string>,
     *     kit: list<string>,
     *     previous_name: ?string,
     * }>
     */
    public function ranks(): array
    {
        $ranks = collect(config('ranks.ranks', []))
            ->map(fn (array $rank, string $key) => [...$rank, 'key' => $key])
            ->sortBy('tier');

        $inheritedCommands = [];
        $previousName = null;
        $result = [];

        foreach ($ranks as $key => $rank) {
            $newCommands = $rank['commands'] ?? [];
            $commands = array_merge($inheritedCommands, $newCommands);

            $result[$key] = [
                ...$rank,
                'new_commands' => $newCommands,
                'commands' => $commands,
                'previous_name' => $previousName,
            ];

            $inheritedCommands = $commands;
            $previousName = $rank['name'];
        }

        return $result;
    }

    /**
     * Rank berdasarkan nama group LuckPerms (= Product::rank_name).
     *
     * @return array<string, mixed>|null
     */
    public function find(?string $rankName): ?array
    {
        if ($rankName === null) {
            return null;
        }

        return $this->ranks()[$rankName] ?? null;
    }

    public function categoryName(): string
    {
        return config('ranks.category', 'Rank');
    }

    /**
     * @return array<string, array{label: string, days: ?int, sort_order: int, commands?: list<string>}>
     */
    public function durations(): array
    {
        return config('ranks.durations', []);
    }

    /**
     * Command RCON durasi ini buat satu rank, dengan :rank diganti nama
     * group LuckPerms-nya. {uuid}/{player} dibiarkan, diganti saat delivery.
     *
     * @return list<string>
     */
    public function commandsFor(string $rankName, string $durationKey): array
    {
        $templates = $this->durations()[$durationKey]['commands'] ?? [];

        return array_values(array_map(
            fn (string $template) => str_replace(':rank', $rankName, $template),
            $templates,
        ));
    }

    /**
     * @return list<array{title: string, description: string}>
     */
    public function sharedPerks(): array
    {
        return config('ranks.shared_perks', []);
    }

    /**
     * @return array<string, array{label: string, format: string}>
     */
    public function slotDefinitions(): array
    {
        return config('ranks.slots', []);
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function commandDefinitions(): array
    {
        return config('ranks.commands', []);
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return config('ranks.notes', []);
    }

    public function formatSlot(string $slotKey, int $value): string
    {
        $format = $this->slotDefinitions()[$slotKey]['format'] ?? ':value';

        return str_replace(':value', (string) $value, $format);
    }

    /**
     * Pembanding jatah pemain biasa tanpa rank, mis. "biasa 5". Null kalau
     * slot ini gak punya 'base' di config.
     */
    public function baseSlotNote(string $slotKey): ?string
    {
        $base = $this->slotDefinitions()[$slotKey]['base'] ?? null;

        return $base === null ? null : "biasa {$base}";
    }

    /**
     * Masalah harga di config yang bikin rank gak boleh di-sync: harga
     * belum diisi ([HARGA]), bukan angka, terlalu kecil, atau gak lebih
     * mahal dari rank di bawahnya (sistem upgrade memotong harga rank baru
     * dengan yang sudah dibayar, jadi tier lebih tinggi wajib lebih mahal).
     *
     * @return list<string>
     */
    public function priceErrors(): array
    {
        $errors = [];

        foreach ($this->durations() as $durationKey => $duration) {
            $previous = null;

            foreach ($this->ranks() as $rank) {
                $price = $rank['prices'][$durationKey] ?? null;
                $label = "{$rank['name']} ({$duration['label']})";

                if ($price === null || $price === self::PRICE_PLACEHOLDER) {
                    $errors[] = "Harga {$label} belum diisi.";
                    $previous = null;

                    continue;
                }

                if (! is_int($price) || $price < self::MINIMUM_PRICE) {
                    $errors[] = "Harga {$label} harus angka rupiah minimal ".self::MINIMUM_PRICE.' (tanpa titik/koma).';
                    $previous = null;

                    continue;
                }

                if ($previous !== null && $price <= $previous['price']) {
                    $errors[] = "Harga {$label} Rp ".number_format($price, 0, ',', '.')
                        ." harus lebih mahal dari {$previous['name']} Rp ".number_format($previous['price'], 0, ',', '.').'.';
                }

                $previous = ['name' => $rank['name'], 'price' => $price];
            }
        }

        return $errors;
    }

    /**
     * Daftar benefit yang disimpan ke kolom products.features, ditampilkan
     * di halaman detail produk (checkout).
     *
     * @param  array<string, mixed>  $rank
     * @return list<string>
     */
    public function featuresFor(array $rank): array
    {
        $features = array_map(fn (array $perk) => $perk['title'], $this->sharedPerks());

        foreach ($this->slotDefinitions() as $slotKey => $slot) {
            if (isset($rank['slots'][$slotKey])) {
                $baseNote = $this->baseSlotNote($slotKey);
                $features[] = "{$slot['label']}: {$this->formatSlot($slotKey, $rank['slots'][$slotKey])}"
                    .($baseNote ? " ({$baseNote})" : '');
            }
        }

        if ($rank['previous_name']) {
            $features[] = "Semua perintah {$rank['previous_name']}";
        }

        foreach ($rank['new_commands'] as $commandKey => $value) {
            $features[] = $this->describeCommand($commandKey, $value);
        }

        if (! empty($rank['kit'])) {
            $features[] = 'Kit mingguan: '.implode(', ', $rank['kit']);
        }

        return $features;
    }

    /**
     * "/repair hand: Perbaiki item di tangan (cooldown 15 menit)".
     */
    public function describeCommand(string $commandKey, true|string $value): string
    {
        $definition = $this->commandDefinitions()[$commandKey] ?? ['label' => $commandKey, 'description' => ''];
        $text = trim("{$definition['label']}: {$definition['description']}", ': ');

        return is_string($value) ? "{$text} ({$value})" : $text;
    }
}
