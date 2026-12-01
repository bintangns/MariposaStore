<?php

/*
|--------------------------------------------------------------------------
| Rank Store Mariposa
|--------------------------------------------------------------------------
|
| Satu-satunya tempat buat ngatur data rank: harga, slot, perintah, isi kit,
| dan catatan yang tampil di halaman Store. Setelah mengubah file ini,
| jalankan:
|
|     php artisan ranks:sync
|
| Command itu memasukkan/memperbarui produk rank di database (harga,
| durasi, benefit). Perubahan teks perk, kit & catatan langsung tampil di
| halaman Store tanpa sync; perubahan HARGA wajib di-sync dulu.
|
| Harga diisi angka rupiah tanpa titik, mis. 50000. Selama masih ada
| '[HARGA]', ranks:sync menolak jalan supaya rank gak kejual Rp0. Harga
| rank yang lebih tinggi wajib lebih mahal dari rank di bawahnya (per
| durasi), karena sistem upgrade memotong harga dengan yang sudah dibayar.
|
*/

return [

    /** Nama kategori produk tempat rank ditampilkan di Store. */
    'category' => 'Rank',

    /**
     * Pilihan durasi yang dijual. Key-nya dipakai di 'prices' tiap rank.
     *
     * 'commands' = command yang dikirim ke server lewat RCON setelah
     * pembayaran, tampil & bisa dilihat di form produk admin. Format:
     * "target: command" (target dari config/minecraft.php rcon_targets).
     * Placeholder: :rank = group LuckPerms (key rank di bawah),
     * {uuid} = UUID pemain (wajib buat "lp user", biar Bedrock ke-cover),
     * {player} = username.
     */
    'durations' => [
        'permanent' => [
            'label' => 'Permanen',
            'days' => null,
            'sort_order' => 3,
            'commands' => [
                // "parent set" menggantikan rank lama.
                'global: lp user {uuid} parent set :rank',
            ],
        ],
        '7_days' => [
            'label' => '7 Hari',
            'days' => 7,
            'sort_order' => 1,
            'commands' => [
                'global: lp user {uuid} parent addtemp :rank 7d',
            ],
        ],
    ],

    /** Perk yang didapat SEMUA rank. */
    'shared_perks' => [
        [
            'title' => 'Prefix rank eksklusif',
            'description' => 'Tampil di TAB dan chat.',
        ],
        [
            'title' => 'Daily Reward Premium (/rewards)',
            'description' => 'Hadiah harian dan mingguan jauh lebih besar dari pemain biasa: uang, Koin, Copper/Silver/Gold Coin, dan kunci crate.',
        ],
        [
            'title' => 'Kit rank mingguan (/kits)',
            'description' => 'Bisa diklaim 1x setiap 7 hari.',
        ],
    ],

    /**
     * Label slot & tanah. ":value" diganti angka dari tiap rank.
     * 'base' (opsional) = jatah pemain biasa tanpa rank, ditampilkan sebagai
     * pembanding, mis. "8 toko (biasa 5)".
     */
    'slots' => [
        'home' => ['label' => 'Rumah (home)', 'format' => '+:value slot'],
        'auction' => ['label' => 'Lelang (auction)', 'format' => '+:value slot'],
        'player_warp' => ['label' => 'Player Warp', 'format' => '+:value slot'],
        'chest_shop' => ['label' => 'Chest Shop', 'format' => ':value toko', 'base' => 5],
        'max_claims' => ['label' => 'Claim tanah', 'format' => 'maks :value claim'],
        'bonus_chunks' => ['label' => 'Bonus chunk', 'format' => '+:value chunk'],
    ],

    /**
     * Daftar perintah (urutan ini dipakai di tabel perbandingan). Tiap rank
     * cukup menulis perintah BARU-nya saja; rank yang lebih tinggi otomatis
     * mewarisi semua perintah rank di bawahnya.
     * 'compare_label' (opsional) = nama baris di tabel perbandingan kalau
     * beda dari 'label'.
     */
    'commands' => [
        'disposal' => ['label' => '/disposal', 'description' => 'Tempat sampah virtual'],
        'nick' => ['label' => '/nick', 'description' => 'Ganti nama tampilan'],
        'nick_color' => ['label' => '/nick berwarna', 'description' => 'Nama tampilan dengan warna'],
        'back' => ['label' => '/back', 'description' => 'Kembali ke lokasi sebelumnya, termasuk setelah mati'],
        'craft' => ['label' => '/craft', 'description' => 'Meja kerja jarak jauh'],
        'repair' => ['label' => '/repair hand', 'description' => 'Perbaiki item di tangan'],
        'tp' => [
            'label' => '/tp <pemain>',
            'compare_label' => '/tp ke pemain',
            'description' => 'Teleport langsung ke pemain lain tanpa perlu /tpa dan tanpa menunggu diterima',
        ],
        'feed' => ['label' => '/feed', 'description' => 'Isi rasa lapar penuh'],
        'enderchest' => ['label' => '/enderchest', 'description' => 'Buka ender chest dari mana saja'],
    ],

    /**
     * Key tiap rank = nama group LuckPerms di server (dipakai buat command
     * otomatis "lp user {uuid} parent ..."). Ganti kalau nama group-nya beda.
     *
     * 'commands': true = dapat perintahnya; teks = dapat + keterangan
     * (mis. cooldown). Nilai di rank yang lebih tinggi menimpa yang lama.
     */
    'ranks' => [
        'knight' => [
            'name' => 'Knight',
            'tier' => 1,
            'color' => '#9ca3af',
            'description' => 'Langkah pertama untuk petualang yang ingin lebih leluasa.',
            'prices' => [
                'permanent' => 50000,
                '7_days' => 10000,
            ],
            'slots' => ['home' => 4, 'auction' => 2, 'player_warp' => 1, 'chest_shop' => 8, 'max_claims' => 5, 'bonus_chunks' => 5],
            'commands' => [
                'disposal' => true,
                'nick' => true,
            ],
            'kit' => [
                'Set alat diamond (pedang, beliung, kapak, sekop)',
                'Armor iron lengkap',
                '16 steak',
                '64 kayu',
                '32 iron',
                '16 gold',
                '4 diamond',
                '1 netherite ingot',
                '30 Copper Coin + 2 Silver Coin',
                '2 kunci Common + 1 kunci Rare',
            ],
        ],

        'lord' => [
            'name' => 'Lord',
            'tier' => 2,
            'color' => '#38bdf8',
            'description' => 'Nama berwarna dan /back untuk kembali setelah mati.',
            'prices' => [
                'permanent' => 125000,
                '7_days' => 20000,
            ],
            'slots' => ['home' => 6, 'auction' => 3, 'player_warp' => 2, 'chest_shop' => 10, 'max_claims' => 7, 'bonus_chunks' => 10],
            'commands' => [
                'nick_color' => true,
                'back' => true,
            ],
            'kit' => [
                'Set alat diamond',
                'Armor diamond lengkap',
                '32 steak',
                '2 golden apple',
                '64 kayu',
                '64 iron',
                '32 gold',
                '6 diamond',
                '2 netherite ingot',
                '50 Copper Coin + 4 Silver Coin',
                '3 kunci Common + 2 kunci Rare',
            ],
        ],

        'paladin' => [
            'name' => 'Paladin',
            'tier' => 3,
            'color' => '#a78bfa',
            'description' => 'Crafting dan perbaikan item dari mana saja.',
            'prices' => [
                'permanent' => 250000,
                '7_days' => 35000,
            ],
            'slots' => ['home' => 8, 'auction' => 4, 'player_warp' => 2, 'chest_shop' => 13, 'max_claims' => 9, 'bonus_chunks' => 15],
            'commands' => [
                'craft' => true,
                'repair' => 'cooldown 15 menit',
                'tp' => true,
            ],
            'kit' => [
                'Pedang & beliung netherite',
                'Kapak & sekop diamond',
                'Armor diamond lengkap',
                '48 steak',
                '4 golden apple',
                '128 kayu',
                '64 gold',
                '8 diamond',
                '2 netherite ingot',
                '4 shulker shell',
                '8 Silver Coin',
                '2 kunci Rare + 1 kunci Epic',
            ],
        ],

        'duke' => [
            'name' => 'Duke',
            'tier' => 4,
            'color' => '#f87171',
            'description' => 'Alat netherite lengkap, /feed, dan repair lebih cepat.',
            'prices' => [
                'permanent' => 450000,
                '7_days' => 55000,
            ],
            'slots' => ['home' => 10, 'auction' => 5, 'player_warp' => 3, 'chest_shop' => 16, 'max_claims' => 11, 'bonus_chunks' => 25],
            'commands' => [
                'feed' => true,
                'repair' => 'cooldown 10 menit',
            ],
            'kit' => [
                'Set alat netherite lengkap',
                'Armor diamond lengkap',
                '64 steak',
                '1 enchanted golden apple',
                '64 gold',
                '12 diamond',
                '3 netherite ingot',
                '4 shulker shell',
                '4 phantom membrane',
                '12 Silver Coin + 1 Gold Coin',
                '3 kunci Rare + 2 kunci Epic',
            ],
        ],

        'king' => [
            'name' => 'King',
            'tier' => 5,
            'color' => '#f4c56f',
            'description' => 'Rank tertinggi. Semua perk Mariposa, tanpa kompromi.',
            'prices' => [
                'permanent' => 700000,
                '7_days' => 85000,
            ],
            'slots' => ['home' => 12, 'auction' => 6, 'player_warp' => 3, 'chest_shop' => 20, 'max_claims' => 13, 'bonus_chunks' => 40],
            'commands' => [
                'enderchest' => true,
                'repair' => 'cooldown 5 menit',
            ],
            'kit' => [
                'Set alat netherite lengkap',
                'Armor netherite lengkap',
                '64 steak',
                '1 enchanted golden apple',
                '64 gold',
                '16 diamond',
                '3 netherite ingot',
                '4 shulker shell',
                '4 phantom membrane',
                '1 nether star',
                '16 Silver Coin + 2 Gold Coin',
                '3 kunci Rare + 2 kunci Epic + 1 kunci Superior',
            ],
        ],
    ],

    /** Catatan yang tampil di bawah tabel perbandingan. */
    'notes' => [
        'Bonus slot dan chunk DITAMBAHKAN ke slot yang sudah kamu miliki (dari level dan pembelian in-game). Slot lama tidak hilang.',
        'Rank 7 Hari: semua perk hilang otomatis setelah 7 hari. Home dan claim yang sudah dibuat tidak dihapus, tapi kamu tidak bisa membuat yang baru melebihi batas normalmu.',
        'Rank aktif otomatis setelah pembayaran. Kalau kamu sedang online, perk slot/tanah aktif dalam ±2 menit; kalau offline, aktif saat login berikutnya.',
        'Saat checkout, pilih Java atau Bedrock lalu masukkan username Minecraft-mu.',
        'Rank permanen menggantikan rank sebelumnya. Pilih rank yang lebih tinggi dari rank yang sudah kamu miliki.',
        '/tp hanya bisa untuk pindah KE pemain lain. Tidak bisa menarik pemain (/tphere) dan tidak bisa ke koordinat.',
        'Pemain yang tidak mau didatangi bisa memakai /tptoggle.',
        '/tp tidak bisa dipakai untuk masuk ke dalam dungeon.',
        'Toko (Chest Shop) yang sudah ada tidak dihapus walaupun rank habis. Kamu hanya tidak bisa membuat toko baru melebihi batas.',
    ],

];
