<?php

namespace App\Http\Controllers;

use App\Models\Cow;
use App\Models\CowSale;
use App\Models\LivestockTag;
use App\Services\LivestockTagService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCowController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:15,30,50'],
            'status' => ['nullable', 'in:available,booked,sold'],
        ]);
        $search = trim((string) $request->query('q', ''));
        $perPage = (int) ($filters['per_page'] ?? 15);
        $status = $filters['status'] ?? 'available';

        $cows = Cow::query()
            ->with(['activeBooking', 'sale', 'currentTag'])
            ->where('status', $status)
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('tag_number', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%')
                        ->orWhere('breed', 'like', '%'.$search.'%')
                        ->orWhereHas('activeBooking', fn ($query) => $query
                            ->where('buyer_name', 'like', '%'.$search.'%')
                            ->orWhere('buyer_whatsapp', 'like', '%'.$search.'%'))
                        ->orWhereHas('sale', fn ($query) => $query
                            ->where('buyer_name', 'like', '%'.$search.'%')
                            ->orWhere('buyer_whatsapp', 'like', '%'.$search.'%'));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.cows.index', [
            'cows' => $cows,
            'search' => $search,
            'perPage' => $perPage,
            'status' => $status,
            'statusCounts' => Cow::query()
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
        ]);
    }

    public function create(): View
    {
        $reusableTags = LivestockTag::query()
            ->whereNull('cow_id')
            ->orderBy('code')
            ->get();

        return view('admin.cows.form', ['cow' => new Cow, 'reusableTags' => $reusableTags]);
    }

    public function store(Request $request, LivestockTagService $tags): RedirectResponse
    {
        $data = $this->validatedCow($request);
        $photos = $data['photos'] ?? [];
        $tagId = $data['livestock_tag_id'] ?? null;
        unset($data['photos'], $data['livestock_tag_id'], $data['remove_photos']);
        $this->normalizeCowPrices($data);

        $data['slug'] = Str::slug(($data['name'] ?: 'sapi').'-'.$data['tag_number'])
            .'-'.Str::lower(Str::random(6));
        $data['status'] = 'available';
        $cow = DB::transaction(function () use ($data, $tagId, $tags) {
            $cow = Cow::create($data);

            if ($tagId) {
                $tag = LivestockTag::query()->lockForUpdate()->findOrFail($tagId);
                $tags->assign($tag, $cow);
            }

            if ($cow->initial_weight_kg) {
                $cow->weightLogs()->create([
                    'weighed_at' => $cow->arrived_at->toDateString(),
                    'weight_kg' => $cow->initial_weight_kg,
                    'note' => 'Berat awal saat registrasi.',
                ]);
            }

            return $cow;
        });
        $this->storeCowPhotos($cow, $photos);

        return redirect()
            ->route('admin.cows.show', $cow)
            ->with('success', 'Data sapi berhasil ditambahkan sebagai individu baru.');
    }

    public function show(Cow $cow): View
    {
        $cow->load([
            'weightLogs' => fn ($query) => $query->latest('weighed_at'),
            'healthRecords' => fn ($query) => $query->latest('recorded_at'),
            'bookings' => fn ($query) => $query->latest('booked_at'),
            'activeBooking',
            'sale',
            'photos',
            'currentTag',
            'tagAssignments' => fn ($query) => $query->with('tag')->latest('assigned_at'),
        ]);

        $reusableTags = LivestockTag::query()
            ->where(function ($query) {
                $query->whereNull('cow_id')
                    ->orWhereHas('cow', fn ($query) => $query->where('status', 'sold'));
            })
            ->orderBy('code')
            ->get();

        return view('admin.cows.show', compact('cow', 'reusableTags'));
    }

    public function edit(Cow $cow): View
    {
        return view('admin.cows.form', ['cow' => $cow, 'reusableTags' => collect()]);
    }

    public function update(Request $request, Cow $cow): RedirectResponse
    {
        $data = $this->validatedCow($request, $cow);
        $photos = $data['photos'] ?? [];
        $removePhotoIds = $data['remove_photos'] ?? [];
        unset($data['photos'], $data['remove_photos']);
        $this->normalizeCowPrices($data);

        foreach ($cow->photos()->whereIn('id', $removePhotoIds)->get() as $photo) {
            throw_unless(
                Storage::disk('public')->delete($photo->photo_path),
                new \RuntimeException('Berkas foto sapi gagal dihapus.'),
            );
            $photo->delete();
        }

        $cow->update($data);
        $this->storeCowPhotos($cow, $photos);

        return redirect()
            ->route('admin.cows.show', $cow)
            ->with('success', 'Data sapi berhasil diperbarui.');
    }

    public function markSold(Request $request, Cow $cow, LivestockTagService $tags): RedirectResponse
    {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_address' => ['required', 'string', 'max:3000'],
            'buyer_whatsapp' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s-]{8,30}$/'],
            'sale_amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ]);

        DB::transaction(function () use ($cow, $tags, $data) {
            $lockedCow = Cow::query()->lockForUpdate()->findOrFail($cow->id);
            abort_unless(in_array($lockedCow->status, ['available', 'booked'], true), 422);

            $booking = $lockedCow->bookings()
                ->whereNull('cancelled_at')
                ->whereNull('converted_to_sale_at')
                ->latest('booked_at')
                ->lockForUpdate()
                ->first();

            $booking?->update(['converted_to_sale_at' => now()]);
            CowSale::create([
                ...$data,
                'cow_id' => $lockedCow->id,
                'sold_at' => now(),
            ]);
            $lockedCow->update([
                'status' => 'sold',
                'sold_at' => now(),
            ]);
            $tags->releaseCowTag($lockedCow);
        });

        return redirect()
            ->route('admin.cows.show', $cow)
            ->with('success', 'Transaksi penjualan tersimpan. QR kini dilepas untuk sapi berikutnya; data sapi dan histori transaksi tetap tersimpan.');
    }

    public function book(Request $request, Cow $cow): RedirectResponse
    {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_address' => ['required', 'string', 'max:3000'],
            'buyer_whatsapp' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s-]{8,30}$/'],
            'down_payment' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ]);

        DB::transaction(function () use ($cow, $data) {
            $lockedCow = Cow::query()->lockForUpdate()->findOrFail($cow->id);
            abort_unless($lockedCow->status === 'available', 422);

            $lockedCow->bookings()->create([
                ...$data,
                'booked_at' => now(),
            ]);
            $lockedCow->update(['status' => 'booked']);
        });

        return redirect()
            ->route('admin.cows.show', $cow)
            ->with('success', 'Booking tersimpan. Sapi tidak lagi tampil di katalog dan QR tetap terpasang.');
    }

    public function cancelBooking(Cow $cow): RedirectResponse
    {
        DB::transaction(function () use ($cow) {
            $lockedCow = Cow::query()->lockForUpdate()->findOrFail($cow->id);
            abort_unless($lockedCow->status === 'booked', 422);
            $booking = $lockedCow->bookings()
                ->whereNull('cancelled_at')
                ->whereNull('converted_to_sale_at')
                ->latest('booked_at')
                ->lockForUpdate()
                ->firstOrFail();
            $booking->update(['cancelled_at' => now()]);
            $lockedCow->update(['status' => 'available']);
        });

        return redirect()
            ->route('admin.cows.show', $cow)
            ->with('success', 'Booking dibatalkan dan dicatat dalam riwayat. Sapi kembali tersedia; QR tetap terpasang.');
    }

    public function assignTag(Request $request, Cow $cow, LivestockTagService $tags): RedirectResponse
    {
        $data = $request->validate([
            'tag_id' => ['required', 'integer', 'exists:livestock_tags,id'],
        ]);
        $tag = LivestockTag::query()->findOrFail($data['tag_id']);
        $tags->assign($tag, $cow);

        return back()->with('success', 'QR fisik '.$tag->code.' sekarang mengarah ke '.$cow->display_name.'. QR tidak perlu dicetak ulang.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedCow(Request $request, ?Cow $cow = null): array
    {
        return $request->validate([
            'tag_number' => ['required', 'string', 'max:80', 'unique:cows,tag_number,'.$cow?->id],
            'name' => ['nullable', 'string', 'max:100'],
            'breed' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:jantan,betina'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'arrived_at' => ['required', 'date', 'before_or_equal:today'],
            'price_min' => ['nullable', 'integer', 'min:0', 'max:999999999999', 'required_with:price_max'],
            'price_max' => ['nullable', 'integer', 'min:0', 'max:999999999999', 'gte:price_min', 'required_with:price_min'],
            'price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'initial_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:2000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer', 'exists:cow_photos,id'],
            'livestock_tag_id' => [
                $cow ? 'prohibited' : 'nullable',
                'integer',
                'exists:livestock_tags,id',
            ],
        ]);
    }

    /**
     * Keep legacy callers compatible while new forms use an explicit range.
     *
     * @param  array<string, mixed>  $data
     */
    private function normalizeCowPrices(array &$data): void
    {
        if (isset($data['price']) && ! isset($data['price_min']) && ! isset($data['price_max'])) {
            $data['price_min'] = $data['price'];
            $data['price_max'] = $data['price'];
        }

        $data['price'] = isset($data['price_min'], $data['price_max']) && $data['price_min'] === $data['price_max']
            ? $data['price_min']
            : null;
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     */
    private function storeCowPhotos(Cow $cow, array $photos): void
    {
        $sortOrder = (int) $cow->photos()->max('sort_order') + 1;

        foreach ($photos as $photo) {
            $photoPath = $photo->store('cows', 'public');
            throw_unless(is_string($photoPath), new \RuntimeException('Foto sapi gagal disimpan.'));
            $cow->photos()->create([
                'photo_path' => $photoPath,
                'sort_order' => $sortOrder++,
            ]);
        }
    }
}
