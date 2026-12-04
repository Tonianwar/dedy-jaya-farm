<?php

namespace Database\Seeders;

use App\Models\Goat;
use App\Models\GoatTag;
use App\Services\GoatTagService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SampleGoatSeeder extends Seeder
{
    public function run(): void
    {
        $goats = [
            ['DJK-2001', 'Barok', 'Boer', 18, 38.5, 6250000, 'Postur berisi dengan kondisi tubuh terjaga dan nafsu makan baik.'],
            ['DJK-2002', 'Jalu', 'Jawa Randu', 16, 34.2, 4750000, 'Aktif, mudah ditangani, dan terbiasa dengan pakan hijauan.'],
            ['DJK-2003', 'Mubarok', 'Etawa', 20, 42.8, 7800000, 'Tubuh tinggi dan sehat dengan catatan perawatan rutin.'],
            ['DJK-2004', 'Rasyid', 'Boer', 15, 32.6, 5400000, 'Pertumbuhan bobot terpantau dan kondisi kandang terjaga.'],
            ['DJK-2005', 'Faris', 'Kacang', 14, 29.4, 3900000, 'Lincah, sehat, dan telah menjalani pemeriksaan berkala.'],
            ['DJK-2006', 'Haidar', 'Jawa Randu', 19, 40.1, 5900000, 'Temperamen tenang dengan kondisi tubuh yang proporsional.'],
            ['DJK-2007', 'Syamil', 'Etawa', 22, 45.3, 8500000, 'Postur besar, sehat, dan memiliki riwayat timbang teratur.'],
            ['DJK-2008', 'Rafi', 'Boer', 13, 30.8, 5100000, 'Aktif dan dirawat dengan pemantauan kesehatan rutin.'],
            ['DJK-2009', 'Aqil', 'Jawa Randu', 17, 36.7, 5200000, 'Kondisi prima dengan bobot yang terus dipantau.'],
            ['DJK-2010', 'Zidan', 'Etawa', 21, 43.6, 8100000, 'Sehat, jinak, dan mendapatkan perawatan kandang teratur.'],
        ];

        foreach ($goats as $index => [$tagNumber, $name, $breed, $ageMonths, $weight, $price, $description]) {
            if (Goat::query()->where('tag_number', $tagNumber)->exists()) {
                continue;
            }

            DB::transaction(function () use ($index, $tagNumber, $name, $breed, $ageMonths, $weight, $price, $description): void {
                $arrivedAt = now()->subMonths(2)->subDays($index + 2)->toDateString();
                $goat = Goat::query()->create([
                    'tag_number' => $tagNumber,
                    'slug' => Str::slug($name.'-'.$tagNumber),
                    'name' => $name,
                    'breed' => $breed,
                    'gender' => 'jantan',
                    'birth_date' => now()->subMonths($ageMonths)->toDateString(),
                    'arrived_at' => $arrivedAt,
                    'price_min' => $price - 250000,
                    'price_max' => $price + 250000,
                    'initial_weight_kg' => $weight - 2.4,
                    'description' => $description,
                    'photo_path' => 'images/goats/sample-goat.svg',
                    'status' => 'available',
                ]);

                $goat->weightLogs()->createMany([
                    [
                        'weighed_at' => $arrivedAt,
                        'weight_kg' => $weight - 2.4,
                        'note' => 'Bobot awal saat kambing tiba di peternakan.',
                    ],
                    [
                        'weighed_at' => now()->subDays($index % 7)->toDateString(),
                        'weight_kg' => $weight,
                        'note' => 'Penimbangan rutin untuk memantau perkembangan bobot.',
                    ],
                ]);

                $goat->healthRecords()->create([
                    'recorded_at' => now()->subDays(20 + $index)->toDateString(),
                    'category' => $index % 2 === 0 ? 'vaccination' : 'care',
                    'title' => $index % 2 === 0 ? 'Vaksinasi dan pemeriksaan rutin' : 'Pemeriksaan kesehatan berkala',
                    'description' => 'Kondisi umum diperiksa dan perawatan preventif dilakukan oleh petugas kandang.',
                ]);

                $tag = GoatTag::query()->firstOrCreate(
                    ['code' => 'QR-'.$tagNumber],
                    ['token' => bin2hex(random_bytes(20))],
                );
                app(GoatTagService::class)->assign($tag, $goat);
            });
        }
    }
}
