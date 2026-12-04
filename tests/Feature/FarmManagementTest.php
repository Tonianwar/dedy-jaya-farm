<?php

namespace Tests\Feature;

use App\Models\Cow;
use App\Models\CowSale;
use App\Models\Goat;
use App\Models\GoatSale;
use App\Models\GoatTag;
use App\Models\GoatTagAssignment;
use App\Models\HealthRecord;
use App\Models\LivestockTag;
use App\Models\LivestockTagAssignment;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WeightLog;
use App\Support\CowPublicUrl;
use Database\Seeders\DemoAdminSeeder;
use Database\Seeders\SampleFarmSeeder;
use Database\Seeders\SampleGoatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FarmManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_only_shows_cows_available_for_sale(): void
    {
        $this->createCow(['name' => 'Sapi Tersedia']);
        $this->createCow(['name' => 'Sapi Booking', 'status' => 'booked']);
        $this->createCow(['name' => 'Sapi Terjual', 'status' => 'sold']);

        $this->get(route('catalog'))
            ->assertOk()
            ->assertSee('Sapi Tersedia')
            ->assertDontSee('Sapi Booking')
            ->assertDontSee('Sapi Terjual');
    }

    public function test_public_catalog_uses_database_pagination_and_keeps_filters_on_next_page(): void
    {
        foreach (range(1, 25) as $number) {
            $this->createCow([
                'name' => 'Katalog '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'breed' => 'Limousin',
            ]);
        }

        $this->get(route('catalog', ['breed' => 'Limousin']))
            ->assertOk()
            ->assertSee('Katalog 25')
            ->assertSee('Katalog 17')
            ->assertDontSee('Katalog 16')
            ->assertSee('Menampilkan 1–9 dari 25 sapi tersedia')
            ->assertSee('page=2', false)
            ->assertSee('page=3', false)
            ->assertSee('breed=Limousin', false);

        $this->get(route('catalog', ['breed' => 'Limousin', 'page' => 2]))
            ->assertOk()
            ->assertSee('Katalog 16')
            ->assertSee('Katalog 08')
            ->assertDontSee('Katalog 07')
            ->assertSee('Menampilkan 10–18 dari 25 sapi tersedia');

        $this->get(route('catalog', ['breed' => 'Limousin', 'per_page' => 6, 'page' => 2]))
            ->assertOk()
            ->assertSee('Katalog 19')
            ->assertSee('Katalog 14')
            ->assertDontSee('Katalog 13')
            ->assertSee('Menampilkan 7–12 dari 25 sapi tersedia')
            ->assertSee('per_page=6', false);
    }

    public function test_admin_cow_list_paginates_database_results_and_supports_larger_pages(): void
    {
        foreach (range(1, 32) as $number) {
            $this->createCow([
                'name' => 'Inventaris '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.cows.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Inventaris 17')
            ->assertDontSee('Inventaris 32')
            ->assertSee('Menampilkan 16–30 dari 32 data sapi')
            ->assertSee('name="per_page"', false);

        $this->get(route('admin.cows.index', ['page' => 2, 'per_page' => 30]))
            ->assertOk()
            ->assertSee('Inventaris 02')
            ->assertDontSee('Inventaris 32')
            ->assertSee('Menampilkan 31–32 dari 32 data sapi');
    }

    public function test_public_catalog_uses_the_assigned_qr_short_slug(): void
    {
        $cow = $this->createCow(['name' => 'Sapi QR']);
        $tag = $this->createTag($cow);

        $this->get(route('catalog'))
            ->assertOk()
            ->assertSee('href="'.route('cows.show', $tag->slug).'"', false);
    }

    public function test_public_catalog_filters_by_breed_and_current_weight_range(): void
    {
        $matchingCow = $this->createCow([
            'name' => 'Bobot Sesuai',
            'breed' => 'Limousin',
            'initial_weight_kg' => 300,
        ]);
        $matchingCow->weightLogs()->create([
            'weighed_at' => '2026-11-10',
            'weight_kg' => 425.5,
        ]);

        $outOfRangeCow = $this->createCow([
            'name' => 'Bobot Di Luar',
            'breed' => 'Limousin',
            'initial_weight_kg' => 500,
        ]);
        $outOfRangeCow->weightLogs()->create([
            'weighed_at' => '2026-11-10',
            'weight_kg' => 260.5,
        ]);

        $this->createCow(['name' => 'Jenis Berbeda', 'breed' => 'Simental', 'initial_weight_kg' => 425]);

        $this->get(route('catalog', [
            'breed' => 'Limousin',
            'weight_min' => 400.5,
            'weight_max' => 450.5,
        ]))
            ->assertOk()
            ->assertSee('Bobot Sesuai')
            ->assertDontSee('Bobot Di Luar')
            ->assertDontSee('Jenis Berbeda')
            ->assertSee('name="weight_min"', false)
            ->assertSee('value="400.5"', false);
    }

    public function test_public_catalog_sorts_cows_by_price_and_places_unpriced_cows_last(): void
    {
        $this->createCow(['name' => 'Harga Murah', 'price' => 10000000]);
        $this->createCow(['name' => 'Harga Mahal', 'price' => 40000000]);
        $this->createCow(['name' => 'Harga Hubungi', 'price' => null]);

        $this->get(route('catalog', ['price_sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Harga Murah', 'Harga Mahal', 'Harga Hubungi']);

        $this->get(route('catalog', ['price_sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Harga Mahal', 'Harga Murah', 'Harga Hubungi']);
    }

    public function test_public_profile_shows_history_and_embeds_valid_youtube_video(): void
    {
        $cow = $this->createCow();
        $cow->healthRecords()->create([
            'recorded_at' => '2026-10-10',
            'category' => 'vaccination',
            'title' => 'Vaksinasi',
            'description' => 'Vaksin rutin.',
            'youtube_url' => 'https://youtu.be/abcdefghijk',
        ]);
        $cow->weightLogs()->create([
            'weighed_at' => '2026-10-12',
            'weight_kg' => 415.5,
            'note' => 'Penimbangan bulanan.',
        ]);

        $this->get(route('cows.show', $cow->slug))
            ->assertOk()
            ->assertSee('Vaksinasi')
            ->assertSee('415,5 kg')
            ->assertSee('Grafik riwayat bobot', false)
            ->assertSee('weight-chart-svg', false)
            ->assertSee('<iframe src="https://www.youtube-nocookie.com/embed/abcdefghijk"', false);
    }

    public function test_booking_hides_cow_from_catalog_and_cancellation_keeps_history_and_qr(): void
    {
        $cow = $this->createCow(['name' => 'Sapi Booking']);
        $tag = $this->createTag($cow);
        $admin = User::factory()->create(['is_admin' => true]);
        $bookingData = [
            'buyer_name' => 'Pembeli Booking',
            'buyer_address' => 'Jalan Banyumas',
            'buyer_whatsapp' => '6281234567890',
            'down_payment' => 5000000,
        ];

        $this->actingAs($admin)
            ->post(route('admin.cows.bookings.store', $cow), $bookingData)
            ->assertRedirect(route('admin.cows.show', $cow));

        $this->assertDatabaseHas('cows', ['id' => $cow->id, 'status' => 'booked']);
        $this->assertDatabaseHas('livestock_tags', ['id' => $tag->id, 'cow_id' => $cow->id]);
        $this->assertDatabaseHas('cow_bookings', ['cow_id' => $cow->id, 'buyer_name' => 'Pembeli Booking']);
        $this->get(route('admin.cows.index', ['status' => 'booked']))
            ->assertOk()
            ->assertSee('Pembeli Booking')
            ->assertSee('DP Rp 5.000.000');
        $this->get(route('catalog'))->assertDontSee('Sapi Booking');
        $this->get(route('cows.show', $tag->slug))
            ->assertOk()
            ->assertSee('Sedang di-booking')
            ->assertDontSee('Pembeli Booking')
            ->assertDontSee('Jalan Banyumas');

        $this->patch(route('admin.cows.bookings.cancel', $cow))
            ->assertRedirect(route('admin.cows.show', $cow));

        $this->assertDatabaseHas('cows', ['id' => $cow->id, 'status' => 'available']);
        $this->assertDatabaseHas('livestock_tags', ['id' => $tag->id, 'cow_id' => $cow->id]);
        $this->assertDatabaseHas('cow_bookings', [
            'cow_id' => $cow->id,
            'buyer_name' => 'Pembeli Booking',
        ]);
        $this->assertNotNull($cow->bookings()->firstOrFail()->fresh()->cancelled_at);
        $this->get(route('catalog'))->assertSee('Sapi Booking');
    }

    public function test_transaction_amount_inputs_accept_full_rupiah_values(): void
    {
        $cow = $this->createCow();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.cows.show', $cow))
            ->assertOk()
            ->assertSee('name="down_payment" min="1" step="1"', false)
            ->assertSee('name="sale_amount" min="1" step="1"', false);

        $this->post(route('admin.cows.bookings.store', $cow), [
            'buyer_name' => 'Pembeli DP',
            'buyer_address' => 'Alamat pembeli',
            'buyer_whatsapp' => '6281234567890',
            'down_payment' => '50000000',
        ])->assertRedirect(route('admin.cows.show', $cow));

        $this->assertDatabaseHas('cow_bookings', [
            'cow_id' => $cow->id,
            'down_payment' => 50000000,
        ]);

        $saleCow = $this->createCow(['name' => 'Sapi Penjualan Uji']);
        $this->patch(route('admin.cows.sold', $saleCow), [
            'buyer_name' => 'Pembeli Lunas',
            'buyer_address' => 'Alamat pembeli',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => '25000000',
        ])->assertRedirect(route('admin.cows.show', $saleCow));

        $this->assertDatabaseHas('cow_sales', [
            'cow_id' => $saleCow->id,
            'sale_amount' => 25000000,
        ]);
    }

    public function test_sale_stores_buyer_details_and_releases_qr_without_exposing_private_data(): void
    {
        $cow = $this->createCow(['name' => 'Sapi Terjual Privat']);
        $tag = $this->createTag($cow);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.cows.sold', $cow), [
                'buyer_name' => 'Pembeli Rahasia',
                'buyer_address' => 'Alamat Pribadi Banyumas',
                'buyer_whatsapp' => '6281234567890',
                'sale_amount' => 30000000,
            ])
            ->assertRedirect(route('admin.cows.show', $cow));

        $this->assertDatabaseHas('cow_sales', [
            'cow_id' => $cow->id,
            'buyer_name' => 'Pembeli Rahasia',
            'sale_amount' => 30000000,
        ]);
        $this->assertDatabaseHas('livestock_tags', ['id' => $tag->id, 'cow_id' => null]);
        $this->get(route('cows.show', $cow->fresh()->slug))
            ->assertOk()
            ->assertSee('Sudah terjual')
            ->assertDontSee('Pembeli Rahasia')
            ->assertDontSee('Alamat Pribadi Banyumas')
            ->assertDontSee('6281234567890');
        $this->actingAs($admin)
            ->get(route('admin.cows.show', $cow))
            ->assertOk()
            ->assertSee('Pembeli Rahasia')
            ->assertSee('Alamat Pribadi Banyumas')
            ->assertSee('30.000.000');
    }

    public function test_booking_can_be_converted_to_sale_and_booking_record_is_preserved(): void
    {
        $cow = $this->createCow();
        $tag = $this->createTag($cow);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post(route('admin.cows.bookings.store', $cow), [
            'buyer_name' => 'Pembeli Jadi',
            'buyer_address' => 'Alamat Pembeli',
            'buyer_whatsapp' => '6281234567890',
            'down_payment' => 4000000,
        ]);

        $this->patch(route('admin.cows.sold', $cow), [
            'buyer_name' => 'Pembeli Jadi',
            'buyer_address' => 'Alamat Pembeli',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => 32000000,
        ])->assertRedirect();

        $booking = $cow->bookings()->firstOrFail()->fresh();
        $this->assertNotNull($booking->converted_to_sale_at);
        $this->assertNull($booking->cancelled_at);
        $this->assertDatabaseHas('cows', ['id' => $cow->id, 'status' => 'sold']);
        $this->assertDatabaseHas('livestock_tags', ['id' => $tag->id, 'cow_id' => null]);
    }

    public function test_catalog_shows_price_range_and_fixed_whatsapp_negotiation_link(): void
    {
        $cow = $this->createCow([
            'name' => 'Sapi Harga Range',
            'price' => null,
            'price_min' => 60000000,
            'price_max' => 70000000,
        ]);

        $this->get(route('catalog'))
            ->assertOk()
            ->assertSee('Rp 60.000.000 – 70.000.000')
            ->assertSee('NEGO VIA WHATSAPP')
            ->assertSee('wa.me/6289525378346', false)
            ->assertSee('Sapi%20Harga%20Range', false)
            ->assertSee(rawurlencode(CowPublicUrl::for($cow)), false);
    }

    public function test_public_profile_embeds_youtube_video_for_weight_records(): void
    {
        $cow = $this->createCow();
        $cow->weightLogs()->create([
            'weighed_at' => '2026-10-12',
            'weight_kg' => 415.5,
            'youtube_url' => 'https://youtu.be/abcdefghijk',
        ]);

        $this->get(route('cows.show', $cow->slug))
            ->assertOk()
            ->assertSee('<iframe src="https://www.youtube-nocookie.com/embed/abcdefghijk"', false)
            ->assertSee(rawurlencode(CowPublicUrl::for($cow)), false);
    }

    public function test_admin_can_upload_and_remove_multiple_cow_photos(): void
    {
        Storage::fake('public');
        $cow = $this->createCow();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->put(route('admin.cows.update', $cow), [
                'tag_number' => $cow->tag_number,
                'name' => $cow->name,
                'breed' => $cow->breed,
                'gender' => $cow->gender,
                'arrived_at' => $cow->arrived_at->toDateString(),
                'price_min' => '25000000',
                'price_max' => '30000000',
                'photos' => [
                    UploadedFile::fake()->image('front.jpg'),
                    UploadedFile::fake()->image('back.jpg'),
                ],
            ])
            ->assertRedirect(route('admin.cows.show', $cow));

        $this->assertCount(2, $cow->photos()->get());
        $this->get(route('cows.show', $cow->slug))
            ->assertOk()
            ->assertSee('Foto Sapi Uji')
            ->assertSee('/storage/cows/', false)
            ->assertSee('data-gallery-main', false)
            ->assertSee('data-gallery-thumbnail', false)
            ->assertSee('animal-gallery-thumbnails', false)
            ->assertDontSee('class="cow-gallery"', false);
        $photo = $cow->photos()->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.cows.update', $cow), [
                'tag_number' => $cow->tag_number,
                'name' => $cow->name,
                'breed' => $cow->breed,
                'gender' => $cow->gender,
                'arrived_at' => $cow->arrived_at->toDateString(),
                'price_min' => '25000000',
                'price_max' => '30000000',
                'remove_photos' => [$photo->id],
            ])
            ->assertRedirect(route('admin.cows.show', $cow));

        $this->assertCount(1, $cow->photos()->get());
    }

    public function test_admin_can_save_a_youtube_video_for_a_weight_record(): void
    {
        $cow = $this->createCow();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.cows.weights.store', $cow), [
                'weighed_at' => '2026-10-12',
                'weight_kg' => 415.5,
                'youtube_url' => 'https://youtu.be/abcdefghijk',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('weight_logs', [
            'cow_id' => $cow->id,
            'youtube_url' => 'https://youtu.be/abcdefghijk',
        ]);
    }

    public function test_public_weight_chart_plots_records_in_chronological_order(): void
    {
        $cow = $this->createCow(['name' => 'Sapi Bergrafik']);
        $cow->weightLogs()->createMany([
            ['weighed_at' => '2026-10-12', 'weight_kg' => 415.5],
            ['weighed_at' => '2026-08-12', 'weight_kg' => 390],
            ['weighed_at' => '2026-09-12', 'weight_kg' => 402.5],
        ]);

        $this->get(route('cows.show', $cow->slug))
            ->assertOk()
            ->assertSeeInOrder([
                '12/08/2026: 390,0 kg',
                '12/09/2026: 402,5 kg',
                '12/10/2026: 415,5 kg',
            ]);
    }

    public function test_public_profile_displays_age_in_readable_years_and_months(): void
    {
        $cow = $this->createCow([
            'birth_date' => now()->subMonths(17)->toDateString(),
        ]);

        $this->get(route('cows.show', $cow->slug))
            ->assertOk()
            ->assertSee('1 tahun 5 bulan');
    }

    public function test_admin_routes_and_qr_generation_require_an_admin_login(): void
    {
        $cow = $this->createCow();

        $tag = $this->createTag($cow);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.tags.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.tags.qr.svg', $tag->code))->assertRedirect(route('admin.login'));
        $this->get(route('admin.tags.qr.png', $tag->code))->assertRedirect(route('admin.login'));
    }

    public function test_only_admins_can_open_the_management_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_dashboard_shows_inventory_and_six_month_sales_charts(): void
    {
        $this->createCow(['name' => 'Tersedia']);
        $bookedCow = $this->createCow(['name' => 'Booking', 'status' => 'booked']);
        $soldLastMonth = $this->createCow(['name' => 'Terjual Bulan Lalu', 'status' => 'sold']);
        $soldThisMonth = $this->createCow(['name' => 'Terjual Bulan Ini', 'status' => 'sold']);
        $bookedCow->bookings()->create([
            'buyer_name' => 'Pembeli Booking',
            'buyer_address' => 'Alamat pembeli',
            'buyer_whatsapp' => '6281234567890',
            'down_payment' => 5000000,
            'booked_at' => now(),
        ]);
        CowSale::query()->create([
            'cow_id' => $soldLastMonth->id,
            'buyer_name' => 'Pembeli Lalu',
            'buyer_address' => 'Alamat pembeli',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => 50000000,
            'sold_at' => now()->startOfMonth()->subMonth()->addDays(3),
        ]);
        CowSale::query()->create([
            'cow_id' => $soldThisMonth->id,
            'buyer_name' => 'Pembeli Bulan Ini',
            'buyer_address' => 'Alamat pembeli',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => 25000000,
            'sold_at' => now()->startOfMonth()->addDays(2),
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('sales-chart-title', false)
            ->assertSee('Omzet 6 bulan terakhir')
            ->assertSee('stock-chart-title', false)
            ->assertSee('Status inventaris')
            ->assertSee('75.000.000')
            ->assertSee('25.000.000')
            ->assertSee('5.000.000')
            ->assertSee('1 tersedia')
            ->assertSee('2 terjual');
    }

    public function test_goat_admin_workflow_public_pages_and_reusable_qr(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $tag = GoatTag::query()->create([
            'code' => 'DJK-QR-0001',
            'token' => bin2hex(random_bytes(20)),
        ]);
        $this->actingAs($admin)
            ->post(route('admin.goats.store'), [
                'tag_number' => 'DJK-0001',
                'name' => 'Kambing Kurban Uji',
                'breed' => 'Etawa',
                'gender' => 'jantan',
                'arrived_at' => '2026-11-01',
                'initial_weight_kg' => 42.5,
                'price_min' => 5000000,
                'price_max' => 6000000,
                'goat_tag_id' => $tag->id,
                'photos' => [
                    UploadedFile::fake()->image('depan.jpg'),
                    UploadedFile::fake()->image('samping.jpg'),
                ],
            ])
            ->assertRedirect();

        $goat = Goat::query()->where('tag_number', 'DJK-0001')->firstOrFail();
        $this->assertDatabaseHas('goats', [
            'id' => $goat->id,
            'status' => 'available',
            'price_min' => 5000000,
            'price_max' => 6000000,
        ]);
        $this->assertDatabaseHas('goat_tags', ['id' => $tag->id, 'goat_id' => $goat->id]);
        $this->assertDatabaseHas('goat_weight_logs', ['goat_id' => $goat->id, 'weight_kg' => 42.5]);
        $this->assertCount(2, $goat->photos);

        $goat->weightLogs()->create([
            'weighed_at' => '2026-11-05',
            'weight_kg' => 44.2,
            'youtube_url' => 'https://youtu.be/abcdefghijk',
        ]);
        $goat->healthRecords()->create([
            'recorded_at' => '2026-11-06',
            'category' => 'vaccination',
            'title' => 'Vaksin kambing',
            'youtube_url' => 'https://youtu.be/abcdefghijk',
        ]);

        $this->get(route('goats.index'))
            ->assertOk()
            ->assertSee('Kambing Kurban Uji')
            ->assertSee('Rp 5.000.000 – 6.000.000');
        $this->get(route('goats.show', $goat->slug))
            ->assertOk()
            ->assertSee('data-gallery-thumbnail', false)
            ->assertSee('https://www.youtube-nocookie.com/embed/abcdefghijk', false)
            ->assertSee('Vaksin kambing');
        $this->get(route('tags.show', $tag->token))
            ->assertRedirect(route('goats.show', $goat->slug));

        $bookingPayload = [
            'buyer_name' => 'Pembeli Kambing',
            'buyer_address' => 'Alamat pembeli kambing',
            'buyer_whatsapp' => '6281234567890',
            'down_payment' => 1000000,
        ];
        $this->post(route('admin.goats.bookings.store', $goat), $bookingPayload)
            ->assertRedirect(route('admin.goats.show', $goat));
        $this->assertDatabaseHas('goat_tags', ['id' => $tag->id, 'goat_id' => $goat->id]);
        $this->get(route('goats.index'))->assertDontSee('Kambing Kurban Uji');
        $this->get(route('goats.show', $goat->slug))
            ->assertOk()
            ->assertSee('Sedang di-booking')
            ->assertDontSee('Pembeli Kambing');

        $this->patch(route('admin.goats.bookings.cancel', $goat))->assertRedirect();
        $this->assertNotNull($goat->bookings()->firstOrFail()->fresh()->cancelled_at);
        $this->assertDatabaseHas('goat_tags', ['id' => $tag->id, 'goat_id' => $goat->id]);

        $this->post(route('admin.goats.sold', $goat), [
            'buyer_name' => 'Pembeli Rahasia Kambing',
            'buyer_address' => 'Alamat Rahasia',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => 5500000,
        ])->assertRedirect();
        $this->assertDatabaseHas('goat_sales', ['goat_id' => $goat->id, 'sale_amount' => 5500000]);
        $this->assertDatabaseHas('goat_tags', ['id' => $tag->id, 'goat_id' => null]);
        $this->get(route('goats.show', $goat->fresh()->slug))
            ->assertOk()
            ->assertDontSee('Pembeli Rahasia Kambing')
            ->assertDontSee('Alamat Rahasia');

        $nextGoat = $this->createGoat(['name' => 'Kambing Berikutnya']);
        $this->post(route('admin.goats.tag.assign', $nextGoat), ['tag_id' => $tag->id])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->get(route('tags.show', $tag->token))
            ->assertRedirect(route('goats.show', $nextGoat->slug));
        $this->assertSame(2, GoatTagAssignment::query()->where('goat_tag_id', $tag->id)->count());

        $this->get(route('admin.goat-tags.qr.svg', $tag->code))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');
    }

    public function test_admin_can_select_goat_featured_items_and_dashboard_includes_goat_sales(): void
    {
        $goats = collect([
            $this->createGoat(['name' => 'Kambing Pilihan Dua']),
            $this->createGoat(['name' => 'Kambing Pilihan Satu']),
            $this->createGoat(['name' => 'Kambing Tidak Dipilih']),
        ]);
        $soldGoat = $this->createGoat(['name' => 'Kambing Terjual', 'status' => 'sold']);
        GoatSale::query()->create([
            'goat_id' => $soldGoat->id,
            'buyer_name' => 'Pembeli',
            'buyer_address' => 'Alamat',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => 7500000,
            'sold_at' => now(),
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.settings.update'), [
                'farm_name' => 'Dedy Jaya Farm',
                'public_url' => 'https://dedijaya.test',
                'hero_eyebrow' => 'PETERNakan',
                'hero_title' => 'Pilihan ternak',
                'hero_description' => 'Deskripsi singkat.',
                'address' => 'Banyumas',
                'featured_cow_ids' => [],
                'featured_goat_ids' => [$goats[1]->id, $goats[0]->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Kambing Pilihan Satu', 'Kambing Pilihan Dua'])
            ->assertDontSee('Kambing Tidak Dipilih');

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kambing')
            ->assertSee('7.500.000')
            ->assertSee('1 kambing');
    }

    public function test_sample_goat_seeder_creates_ten_available_goats_and_is_idempotent(): void
    {
        $this->seed(SampleGoatSeeder::class);
        $this->seed(SampleGoatSeeder::class);

        $this->assertDatabaseCount('goats', 10);
        $this->assertDatabaseCount('goat_tags', 10);
        $this->assertDatabaseCount('goat_tag_assignments', 10);
        $this->assertDatabaseCount('goat_weight_logs', 20);
        $this->assertDatabaseCount('goat_health_records', 10);
        $this->assertSame(10, Goat::query()->where('status', 'available')->count());
        $this->assertSame(10, Goat::query()->where('photo_path', 'images/goats/sample-goat.svg')->count());

        $this->get(route('goats.index'))
            ->assertOk()
            ->assertSee('Zidan')
            ->assertSee('images/goats/sample-goat.svg');
    }

    public function test_home_smart_search_filters_cows_and_goats_by_an_indonesian_price_range(): void
    {
        $this->createGoat([
            'name' => 'Kambing Harga Rendah',
            'price_min' => 2400000,
            'price_max' => 2700000,
        ]);
        $this->createGoat([
            'name' => 'Kambing Harga Tinggi',
            'price_min' => 2900000,
            'price_max' => 3100000,
        ]);
        $this->createGoat([
            'name' => 'Kambing Di Luar Harga',
            'price_min' => 3200000,
            'price_max' => 3500000,
        ]);
        $this->createCow([
            'name' => 'Sapi Harga Sesuai',
            'price_min' => 2800000,
            'price_max' => 3200000,
        ]);
        $this->createCow([
            'name' => 'Sapi Di Luar Harga',
            'price_min' => 3300000,
            'price_max' => 3600000,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('home-smart-search')
            ->assertSee('Katalog sapi')
            ->assertSee('Katalog kambing')
            ->assertSee('sapi 25 sampai 30jt')
            ->assertSee(route('livestock.search'));

        $this->get(route('livestock.search', ['q' => 'ternak yang harganya 2,5 sampai 3jt']))
            ->assertOk()
            ->assertSee('Kambing Harga Rendah')
            ->assertSee('Kambing Harga Tinggi')
            ->assertSee('Sapi Harga Sesuai')
            ->assertDontSee('Kambing Di Luar Harga')
            ->assertDontSee('Sapi Di Luar Harga')
            ->assertSee('Rp 2.500.000 – Rp 3.000.000');

        $this->get(route('livestock.search', ['q' => 'sapi 2,5 sampai 3jt']))
            ->assertOk()
            ->assertSee('Sapi Harga Sesuai')
            ->assertDontSee('Kambing Harga Rendah');

        $this->get(route('livestock.search', ['q' => 'kambing 2,5 sampai 3jt']))
            ->assertOk()
            ->assertSee('Kambing Harga Rendah')
            ->assertDontSee('Sapi Harga Sesuai');
    }

    public function test_admin_can_sign_in_to_the_management_panel(): void
    {
        $admin = User::factory()->create([
            'email' => 'operator@dedijayafarm.test',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->post(route('admin.login'), [
            'email' => 'operator@dedijayafarm.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_layout_hides_public_navigation_and_footer(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Data sapi')
            ->assertSee('Data kambing')
            ->assertDontSee('Beranda')
            ->assertDontSee('Katalog sapi')
            ->assertDontSee('Katalog kambing')
            ->assertDontSee('Kontak')
            ->assertDontSee('QR ternak')
            ->assertDontSee('site-footer', false);
    }

    public function test_local_database_seeder_creates_a_demo_admin_that_can_sign_in(): void
    {
        config(['app.env' => 'local']);

        $this->seed(DemoAdminSeeder::class);
        $this->seed(DemoAdminSeeder::class);

        $this->assertDatabaseHas('users', [
            'name' => 'Admin Demo',
            'email' => 'admin@dedijayafarm.test',
            'is_admin' => true,
        ]);
        $this->assertSame(1, User::query()->where('email', 'admin@dedijayafarm.test')->count());

        $this->post(route('admin.login'), [
            'email' => 'admin@dedijayafarm.test',
            'password' => 'DedyJayaDemo!2026',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_database_seeder_does_not_create_demo_admin_outside_local_environment(): void
    {
        config(['app.env' => 'production']);

        $this->seed(DemoAdminSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'admin@dedijayafarm.test']);
    }

    public function test_admin_can_download_svg_and_png_qr_codes(): void
    {
        $cow = $this->createCow();
        $tag = $this->createTag($cow);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('admin.tags.qr.svg', $tag->code))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename="'.$tag->code.'.svg"')
            ->assertSee('<svg', false);

        $png = $this->get(route('admin.tags.qr.png', $tag->code));
        $png->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('content-disposition', 'attachment; filename="'.$tag->code.'.png"');
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png->getContent());
    }

    public function test_cow_list_has_qr_download_actions_and_tag_management_link(): void
    {
        $cow = $this->createCow(['name' => 'Sapi Dengan QR']);
        $tag = $this->createTag($cow);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.cows.index'))
            ->assertOk()
            ->assertSee('Kelola QR fisik')
            ->assertSee('Sapi Dengan QR')
            ->assertSee(route('admin.tags.qr.svg', $tag->code), false)
            ->assertSee(route('admin.tags.qr.png', $tag->code), false);
    }

    public function test_admin_can_generate_a_short_qr_without_a_cow_and_assign_it_later(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->post(route('admin.tags.store'), ['code' => 'DJF-QR-NEW01'])
            ->assertRedirect(route('admin.tags.index'));

        $tag = LivestockTag::query()->where('code', 'DJF-QR-NEW01')->firstOrFail();
        $this->assertSame('djf-qr-new01', $tag->slug);
        $this->assertSame(config('app.url').'/sapi/djf-qr-new01', CowPublicUrl::forTag($tag));
        $this->get(route('cows.show', $tag->slug))
            ->assertOk()
            ->assertSee('Tag sedang disiapkan');

        $cow = $this->createCow(['name' => 'Sapi QR Baru']);
        $this->actingAs($admin)
            ->post(route('admin.cows.tag.assign', $cow), ['tag_id' => $tag->id])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->get(route('cows.show', $tag->slug))
            ->assertOk()
            ->assertSee('Sapi QR Baru');

        $this->get(route('admin.tags.index'))
            ->assertOk()
            ->assertSee('/sapi/djf-qr-new01');
    }

    public function test_qr_url_uses_domain_saved_in_database(): void
    {
        $cow = $this->createCow();
        $tag = $this->createTag($cow);
        SiteSetting::setMany(['public_url' => 'https://dedijayafarm.id']);

        $this->assertSame(
            'https://dedijayafarm.id/sapi/'.$tag->slug,
            CowPublicUrl::forTag($tag),
        );
    }

    public function test_sold_cow_remains_reachable_with_history_but_is_removed_from_catalog(): void
    {
        $cow = $this->createCow(['name' => 'Sapi Purna', 'status' => 'sold']);
        $cow->weightLogs()->create([
            'weighed_at' => '2026-09-10',
            'weight_kg' => 500,
        ]);

        $this->get(route('catalog'))->assertDontSee('Sapi Purna');
        $this->get(route('cows.show', $cow->slug))
            ->assertOk()
            ->assertSee('Sudah terjual')
            ->assertSee('500,0 kg')
            ->assertSee('Sapi Purna');

        $this->assertDatabaseHas('weight_logs', ['cow_id' => $cow->id, 'weight_kg' => 500]);
    }

    public function test_admin_can_create_a_new_cow_and_capture_initial_weight(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.cows.store'), [
                'tag_number' => 'DJF-0009',
                'name' => 'Manggala',
                'breed' => 'Simental',
                'gender' => 'jantan',
                'arrived_at' => '2026-11-01',
                'initial_weight_kg' => '381.5',
                'price' => '28000000',
            ])
            ->assertRedirect();

        $cow = Cow::query()->where('tag_number', 'DJF-0009')->with('currentTag')->firstOrFail();
        $this->assertNull($cow->currentTag);
        $this->assertTrue(WeightLog::query()
            ->where('cow_id', $cow->id)
            ->whereDate('weighed_at', '2026-11-01')
            ->where('weight_kg', 381.5)
            ->exists());
    }

    public function test_admin_can_mark_a_cow_sold_without_deleting_its_record(): void
    {
        $cow = $this->createCow();
        $tag = $this->createTag($cow);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch(route('admin.cows.sold', $cow), $this->saleData())
            ->assertRedirect(route('admin.cows.show', $cow));

        $this->assertDatabaseHas('cows', ['id' => $cow->id, 'status' => 'sold']);
        $this->assertNotNull($cow->fresh()->sold_at);
        $this->assertSame($tag->slug.'-sold1', $cow->fresh()->slug);
        $this->assertDatabaseHas('livestock_tags', ['id' => $tag->id, 'cow_id' => null]);
        $this->assertNotNull(LivestockTagAssignment::query()
            ->where('livestock_tag_id', $tag->id)
            ->firstOrFail()
            ->released_at);
    }

    public function test_non_youtube_video_links_are_rejected(): void
    {
        $cow = $this->createCow();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.cows.health-records.store', $cow), [
                'recorded_at' => '2026-11-01',
                'category' => 'care',
                'title' => 'Perawatan',
                'youtube_url' => 'https://example.com/video.mp4',
            ])
            ->assertSessionHasErrors('youtube_url');

        $this->assertSame(0, HealthRecord::query()->count());
    }

    public function test_admin_settings_update_brand_domain_and_whatsapp(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.settings.update'), [
                'farm_name' => 'Dedy Jaya Farm',
                'public_url' => 'https://dedijayafarm.id/',
                'whatsapp' => '6281234567890',
                'hero_eyebrow' => 'TERNAK BANYUMAS',
                'hero_title' => 'Dari kandang kami.',
                'hero_description' => 'Sapi dengan rekam jejak.',
                'home_show_hero' => '1',
                'home_show_traceability' => '0',
                'home_show_featured' => '1',
                'home_show_care_story' => '0',
                'home_show_contact' => '1',
                'address' => 'Banyumas',
                'contact_phone' => '08123456789',
                'contact_email' => 'halo@dedijaya.test',
                'opening_hours' => 'Senin sampai Sabtu',
                'instagram_url' => 'https://www.instagram.com/dedyjayafarm/',
                'google_maps_url' => 'https://www.google.com/maps/place/Dedy+Jaya+Farm/',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('site_settings', ['key' => 'farm_name', 'value' => 'Dedy Jaya Farm']);
        $this->assertDatabaseHas('site_settings', ['key' => 'public_url', 'value' => 'https://dedijayafarm.id']);
        $this->assertDatabaseHas('site_settings', ['key' => 'whatsapp', 'value' => '6281234567890']);
        $this->assertDatabaseHas('site_settings', ['key' => 'instagram_url', 'value' => 'https://www.instagram.com/dedyjayafarm/']);
        $this->assertDatabaseHas('site_settings', ['key' => 'google_maps_url', 'value' => 'https://www.google.com/maps/place/Dedy+Jaya+Farm/']);
        $this->assertDatabaseHas('site_settings', ['key' => 'home_show_traceability', 'value' => '0']);
        $this->assertDatabaseHas('site_settings', ['key' => 'home_show_contact', 'value' => '1']);
    }

    public function test_invalid_social_links_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.settings.update'), [
                'farm_name' => 'Dedy Jaya Farm',
                'public_url' => 'https://dedijayafarm.id',
                'whatsapp' => '',
                'hero_eyebrow' => 'TERNAK BANYUMAS',
                'hero_title' => 'Dari kandang kami.',
                'hero_description' => 'Sapi dengan rekam jejak.',
                'address' => 'Banyumas',
                'instagram_url' => 'https://example.com/fake-instagram',
                'google_maps_url' => 'https://example.com/fake-map',
            ])
            ->assertSessionHasErrors(['instagram_url', 'google_maps_url']);
    }

    public function test_whatsapp_float_is_shown_when_number_is_configured(): void
    {
        SiteSetting::setMany(['whatsapp' => '6281234567890']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="whatsapp-float"', false)
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_domain_setting_rejects_paths_and_query_parameters(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->put(route('admin.settings.update'), [
                'farm_name' => 'Dedy Jaya Farm',
                'public_url' => 'https://dedijayafarm.id/catalog?source=tag',
                'whatsapp' => '',
            ])
            ->assertSessionHasErrors('public_url');
    }

    public function test_reusable_qr_uses_short_slug_and_archives_sold_cow_with_incremented_slug(): void
    {
        $oldCow = $this->createCow(['name' => 'Sapi Pertama']);
        $tag = $this->createTag($oldCow);
        $newCow = $this->createCow(['name' => 'Sapi Kedua']);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch(route('admin.cows.sold', $oldCow), $this->saleData())
            ->assertRedirect();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.cows.tag.assign', $newCow), ['tag_id' => $tag->id])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->get(route('tags.show', $tag->token))
            ->assertRedirect(route('cows.show', $tag->slug));

        $this->get(route('cows.show', $tag->slug))
            ->assertOk()
            ->assertSee('Sapi Kedua');

        $archivedCow = $oldCow->fresh();
        $this->assertSame($tag->slug.'-sold1', $archivedCow->slug);
        $this->get(route('cows.show', $archivedCow->slug))
            ->assertOk()
            ->assertSee('Sudah terjual')
            ->assertSee('Sapi Pertama');

        $this->assertDatabaseHas('livestock_tags', [
            'id' => $tag->id,
            'cow_id' => $newCow->id,
        ]);
        $this->assertSame(2, LivestockTagAssignment::query()->where('livestock_tag_id', $tag->id)->count());

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch(route('admin.cows.sold', $newCow), $this->saleData())
            ->assertRedirect();

        $this->assertSame($tag->slug.'-sold2', $newCow->fresh()->slug);
        $this->get(route('cows.show', $tag->slug))
            ->assertOk()
            ->assertSee('Tag sedang disiapkan');
    }

    public function test_admin_can_reuse_a_released_qr_when_registering_the_next_cow(): void
    {
        $oldCow = $this->createCow(['name' => 'Sapi Sebelumnya']);
        $tag = $this->createTag($oldCow);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->patch(route('admin.cows.sold', $oldCow), $this->saleData());

        $this->actingAs($admin)
            ->post(route('admin.cows.store'), [
                'tag_number' => 'DJF-BARU-1',
                'name' => 'Sapi Pengganti',
                'breed' => 'Simental',
                'gender' => 'jantan',
                'arrived_at' => '2026-11-01',
                'livestock_tag_id' => $tag->id,
            ])
            ->assertRedirect();

        $newCow = Cow::query()->where('tag_number', 'DJF-BARU-1')->firstOrFail();
        $this->assertDatabaseHas('livestock_tags', ['id' => $tag->id, 'cow_id' => $newCow->id]);
        $this->get(route('tags.show', $tag->token))
            ->assertRedirect(route('cows.show', $tag->slug));
        $this->get(route('cows.show', $tag->slug))->assertOk()->assertSee('Sapi Pengganti');
        $this->assertSame($tag->slug.'-sold1', $oldCow->fresh()->slug);
    }

    public function test_unassigned_qr_displays_a_reusable_tag_message(): void
    {
        $tag = LivestockTag::query()->create([
            'code' => 'QR-AVAILABLE',
            'token' => str_repeat('a', 40),
            'slug' => 'qr-available',
        ]);

        $this->get(route('tags.show', $tag->token))
            ->assertRedirect(route('cows.show', $tag->slug));

        $this->get(route('cows.show', $tag->slug))
            ->assertOk()
            ->assertSee('Tag sedang disiapkan')
            ->assertSee($tag->code);
    }

    public function test_home_page_has_dynamic_profile_and_contact_and_hides_admin_login(): void
    {
        SiteSetting::setMany([
            'farm_name' => 'Peternakan Uji',
            'hero_title' => 'Sapi pilihan Banyumas',
            'address' => 'Banyumas',
            'contact_phone' => '08123456789',
            'contact_email' => 'halo@dedijaya.test',
            'opening_hours' => 'Senin sampai Sabtu',
            'hero_eyebrow' => 'TERNAK BANYUMAS',
            'hero_description' => 'Profil dan riwayat sapi.',
            'instagram_url' => 'https://www.instagram.com/dedyjayafarm/',
            'google_maps_url' => 'https://www.google.com/maps/place/Dedy+Jaya+Farm/',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Peternakan Uji')
            ->assertSee('Sapi pilihan Banyumas')
            ->assertDontSee('TENTANG KAMI')
            ->assertDontSee('Tentang kami')
            ->assertSee('halo@dedijaya.test')
            ->assertSee('dedy-jaya-farm-logo.png')
            ->assertSee('Peta lokasi Peternakan Uji')
            ->assertSee('https://www.instagram.com/dedyjayafarm/')
            ->assertSee('https://www.google.com/maps/place/Dedy+Jaya+Farm/')
            ->assertDontSee(route('admin.login'));
    }

    public function test_home_page_sections_can_be_selected_in_admin_settings(): void
    {
        SiteSetting::setMany([
            'home_show_hero' => '0',
            'home_show_traceability' => '0',
            'home_show_featured' => '0',
            'home_show_care_story' => '0',
            'home_show_contact' => '0',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('TENTANG KAMI')
            ->assertDontSee('TERNAK TERPILIH · BANYUMAS')
            ->assertDontSee('SETIAP TERNAK PUNYA CERITA')
            ->assertDontSee('KATALOG PILIHAN')
            ->assertDontSee('Perjalanan setiap sapi, tercatat.')
            ->assertDontSee('MARI BERKUNJUNG');

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Bagian yang ditampilkan')
            ->assertSee('name="home_show_hero"', false);
    }

    public function test_home_featured_cows_follow_admin_selection_order_and_scroll_horizontally(): void
    {
        $cows = collect([
            $this->createCow(['name' => 'Pilihan Empat']),
            $this->createCow(['name' => 'Pilihan Dua']),
            $this->createCow(['name' => 'Pilihan Tiga']),
            $this->createCow(['name' => 'Pilihan Satu']),
            $this->createCow(['name' => 'Tidak Dipilih']),
        ]);
        SiteSetting::setMany([
            'home_featured_cow_ids' => json_encode([
                $cows[3]->id,
                $cows[1]->id,
                $cows[2]->id,
                $cows[0]->id,
            ], JSON_THROW_ON_ERROR),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="featured-cow-track"', false)
            ->assertSeeInOrder(['Pilihan Satu', 'Pilihan Dua', 'Pilihan Tiga', 'Pilihan Empat'])
            ->assertDontSee('Tidak Dipilih');

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Pilih katalog pilihan')
            ->assertSee('hingga 9 sapi tersedia')
            ->assertSee('name="featured_cow_ids[]"', false);
    }

    public function test_admin_can_save_up_to_nine_available_home_featured_cows(): void
    {
        $cows = collect(range(1, 10))
            ->map(fn ($number) => $this->createCow(['name' => 'Featured '.$number]));
        $admin = User::factory()->create(['is_admin' => true]);
        $payload = [
            'farm_name' => 'Dedy Jaya Farm',
            'public_url' => 'https://dedijaya.test',
            'hero_eyebrow' => 'PETERNAKAN BANYUMAS',
            'hero_title' => 'Ternak terpilih',
            'hero_description' => 'Profil sapi pilihan.',
            'home_show_hero' => '1',
            'home_show_traceability' => '1',
            'home_show_featured' => '1',
            'home_show_care_story' => '1',
            'home_show_contact' => '1',
            'address' => 'Banyumas',
            'featured_cow_ids' => $cows->take(9)->pluck('id')->all(),
        ];

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $cows->take(9)->pluck('id')->all(),
            json_decode(SiteSetting::get('home_featured_cow_ids'), true, 512, JSON_THROW_ON_ERROR),
        );

        $this->put(route('admin.settings.update'), [
            ...$payload,
            'featured_cow_ids' => $cows->pluck('id')->all(),
        ])->assertSessionHasErrors('featured_cow_ids');
    }

    public function test_sample_farm_seeder_creates_forty_cows_only_once(): void
    {
        $this->seed(SampleFarmSeeder::class);
        $this->seed(SampleFarmSeeder::class);

        $this->assertSame(40, Cow::query()->count());
        $this->assertSame(40, LivestockTag::query()->count());
        $this->assertSame(40, LivestockTagAssignment::query()->whereNull('released_at')->count());
        $this->assertSame(80, WeightLog::query()->count());
        $this->assertDatabaseHas('cows', ['tag_number' => 'DJF-1011', 'name' => 'Mahesa']);
        $this->assertDatabaseHas('cows', ['tag_number' => 'DJF-1040', 'name' => 'Cempaka']);
        $this->assertDatabaseHas('cows', [
            'tag_number' => 'DJF-1001',
            'price' => null,
            'price_min' => 33750000,
            'price_max' => 35750000,
        ]);
        $this->assertSame(40, Cow::query()
            ->whereNotNull('price_min')
            ->whereNotNull('price_max')
            ->count());
    }

    public function test_sample_farm_seeder_adds_missing_demo_cows_without_overwriting_existing_cows(): void
    {
        $existingCow = $this->createCow(['name' => 'Sapi Milik Peternakan']);

        $this->seed(SampleFarmSeeder::class);
        $this->seed(SampleFarmSeeder::class);

        $this->assertSame(41, Cow::query()->count());
        $this->assertSame('Sapi Milik Peternakan', $existingCow->fresh()->name);
        $this->assertSame(25000000, $existingCow->fresh()->price);
        $this->assertNull($existingCow->fresh()->price_min);
        $this->assertSame(40, LivestockTag::query()->count());
    }

    public function test_sample_farm_seeder_migrates_existing_demo_prices_to_ranges(): void
    {
        $existingDemoCow = $this->createCow([
            'tag_number' => 'DJF-1001',
            'name' => 'Bima tersimpan',
            'price' => 34750000,
        ]);

        $this->seed(SampleFarmSeeder::class);
        $this->seed(SampleFarmSeeder::class);

        $existingDemoCow->refresh();
        $this->assertSame('Bima tersimpan', $existingDemoCow->name);
        $this->assertNull($existingDemoCow->price);
        $this->assertSame(33750000, $existingDemoCow->price_min);
        $this->assertSame(35750000, $existingDemoCow->price_max);
        $this->assertSame(40, Cow::query()->count());
    }

    public function test_sample_farm_seeder_expands_migration_backfilled_fixed_prices_to_ranges(): void
    {
        $existingDemoCow = $this->createCow([
            'tag_number' => 'DJF-1001',
            'name' => 'Bima tersimpan',
            'price' => 34750000,
            'price_min' => 34750000,
            'price_max' => 34750000,
        ]);

        $this->seed(SampleFarmSeeder::class);

        $existingDemoCow->refresh();
        $this->assertSame('Bima tersimpan', $existingDemoCow->name);
        $this->assertNull($existingDemoCow->price);
        $this->assertSame(33750000, $existingDemoCow->price_min);
        $this->assertSame(35750000, $existingDemoCow->price_max);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createGoat(array $overrides = []): Goat
    {
        return Goat::query()->create(array_merge([
            'tag_number' => 'DJK-'.fake()->unique()->numerify('####'),
            'slug' => 'kambing-'.fake()->unique()->slug(),
            'name' => 'Kambing Uji',
            'breed' => 'Etawa',
            'gender' => 'jantan',
            'arrived_at' => '2026-08-01',
            'initial_weight_kg' => 40,
            'price_min' => 5000000,
            'price_max' => 6000000,
            'status' => 'available',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createCow(array $overrides = []): Cow
    {
        return Cow::query()->create(array_merge([
            'tag_number' => 'DJF-'.fake()->unique()->numerify('####'),
            'slug' => 'sapi-'.fake()->unique()->slug(),
            'name' => 'Sapi Uji',
            'breed' => 'Simental',
            'gender' => 'jantan',
            'arrived_at' => '2026-08-01',
            'initial_weight_kg' => 350,
            'price' => 25000000,
            'status' => 'available',
        ], $overrides));
    }

    /**
     * @return array<string, int|string>
     */
    private function saleData(): array
    {
        return [
            'buyer_name' => 'Pembeli Test',
            'buyer_address' => 'Alamat Pembeli Test',
            'buyer_whatsapp' => '6281234567890',
            'sale_amount' => 30000000,
        ];
    }

    private function createTag(Cow $cow): LivestockTag
    {
        $tag = LivestockTag::query()->create([
            'code' => 'QR-'.fake()->unique()->numerify('######'),
            'token' => bin2hex(random_bytes(20)),
            'slug' => 'qr-'.fake()->unique()->numerify('######'),
            'cow_id' => $cow->id,
        ]);
        $tag->assignments()->create([
            'cow_id' => $cow->id,
            'assigned_at' => now(),
        ]);

        return $tag;
    }
}
