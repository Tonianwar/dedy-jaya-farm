<?php

namespace App\Http\Controllers;

use App\Models\Goat;
use App\Models\GoatSale;
use App\Models\GoatTag;
use App\Services\GoatTagService;
use App\Support\YouTube;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminGoatController extends Controller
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
        $goats = Goat::query()
            ->with(['activeBooking', 'sale'])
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

        return view('admin.goats.index', [
            'goats' => $goats,
            'search' => $search,
            'perPage' => $perPage,
            'status' => $status,
            'statusCounts' => Goat::query()
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.goats.form', [
            'goat' => new Goat,
            'reusableTags' => GoatTag::query()->whereNull('goat_id')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, GoatTagService $tags): RedirectResponse
    {
        $data = $this->validatedGoat($request);
        $photos = $data['photos'] ?? [];
        $tagId = $data['goat_tag_id'] ?? null;
        unset($data['photos'], $data['goat_tag_id'], $data['remove_photos']);
        $this->normalizePrices($data);
        $data['slug'] = Str::slug(($data['name'] ?: 'kambing').'-'.$data['tag_number'])
            .'-'.Str::lower(Str::random(6));
        $data['status'] = 'available';

        $goat = DB::transaction(function () use ($data, $tagId, $tags) {
            $goat = Goat::create($data);
            if ($tagId) {
                $tag = GoatTag::query()->lockForUpdate()->findOrFail($tagId);
                $tags->assign($tag, $goat);
            }
            if ($goat->initial_weight_kg) {
                $goat->weightLogs()->create([
                    'weighed_at' => $goat->arrived_at->toDateString(),
                    'weight_kg' => $goat->initial_weight_kg,
                    'note' => 'Berat awal saat registrasi.',
                ]);
            }

            return $goat;
        });
        $this->storePhotos($goat, $photos);

        return redirect()->route('admin.goats.show', $goat)
            ->with('success', 'Data kambing kurban berhasil ditambahkan.');
    }

    public function show(Goat $goat): View
    {
        $goat->load([
            'weightLogs' => fn ($query) => $query->latest('weighed_at'),
            'healthRecords' => fn ($query) => $query->latest('recorded_at'),
            'bookings' => fn ($query) => $query->latest('booked_at'),
            'activeBooking',
            'sale',
            'photos',
            'currentTag',
            'tagAssignments' => fn ($query) => $query->with('tag')->latest('assigned_at'),
        ]);
        $reusableTags = GoatTag::query()
            ->where(function ($query) {
                $query->whereNull('goat_id')
                    ->orWhereHas('goat', fn ($query) => $query->where('status', 'sold'));
            })
            ->orderBy('code')
            ->get();

        return view('admin.goats.show', compact('goat', 'reusableTags'));
    }

    public function edit(Goat $goat): View
    {
        $goat->load('photos');

        return view('admin.goats.form', ['goat' => $goat, 'reusableTags' => collect()]);
    }

    public function update(Request $request, Goat $goat): RedirectResponse
    {
        $data = $this->validatedGoat($request, $goat);
        $photos = $data['photos'] ?? [];
        $removePhotoIds = $data['remove_photos'] ?? [];
        unset($data['photos'], $data['remove_photos']);
        $this->normalizePrices($data);

        foreach ($goat->photos()->whereIn('id', $removePhotoIds)->get() as $photo) {
            throw_unless(Storage::disk('public')->delete($photo->photo_path), new \RuntimeException('Berkas foto kambing gagal dihapus.'));
            $photo->delete();
        }
        $goat->update($data);
        $this->storePhotos($goat, $photos);

        return redirect()->route('admin.goats.show', $goat)->with('success', 'Data kambing berhasil diperbarui.');
    }

    public function book(Request $request, Goat $goat): RedirectResponse
    {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_address' => ['required', 'string', 'max:3000'],
            'buyer_whatsapp' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s-]{8,30}$/'],
            'down_payment' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ]);
        DB::transaction(function () use ($goat, $data) {
            $lockedGoat = Goat::query()->lockForUpdate()->findOrFail($goat->id);
            abort_unless($lockedGoat->status === 'available', 422);
            $lockedGoat->bookings()->create([...$data, 'booked_at' => now()]);
            $lockedGoat->update(['status' => 'booked']);
        });

        return redirect()->route('admin.goats.show', $goat)
            ->with('success', 'Booking kambing tersimpan. QR tetap terpasang.');
    }

    public function cancelBooking(Goat $goat): RedirectResponse
    {
        DB::transaction(function () use ($goat) {
            $lockedGoat = Goat::query()->lockForUpdate()->findOrFail($goat->id);
            abort_unless($lockedGoat->status === 'booked', 422);
            $booking = $lockedGoat->bookings()->whereNull('cancelled_at')
                ->whereNull('converted_to_sale_at')->latest('booked_at')->lockForUpdate()->firstOrFail();
            $booking->update(['cancelled_at' => now()]);
            $lockedGoat->update(['status' => 'available']);
        });

        return redirect()->route('admin.goats.show', $goat)
            ->with('success', 'Booking dibatalkan dan diarsipkan. Kambing kembali tersedia.');
    }

    public function markSold(Request $request, Goat $goat, GoatTagService $tags): RedirectResponse
    {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'buyer_address' => ['required', 'string', 'max:3000'],
            'buyer_whatsapp' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s-]{8,30}$/'],
            'sale_amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ]);
        DB::transaction(function () use ($goat, $tags, $data) {
            $lockedGoat = Goat::query()->lockForUpdate()->findOrFail($goat->id);
            abort_unless(in_array($lockedGoat->status, ['available', 'booked'], true), 422);
            $booking = $lockedGoat->bookings()->whereNull('cancelled_at')
                ->whereNull('converted_to_sale_at')->latest('booked_at')->lockForUpdate()->first();
            $booking?->update(['converted_to_sale_at' => now()]);
            GoatSale::create([...$data, 'goat_id' => $lockedGoat->id, 'sold_at' => now()]);
            $lockedGoat->update(['status' => 'sold', 'sold_at' => now()]);
            $tags->releaseGoatTag($lockedGoat);
        });

        return redirect()->route('admin.goats.show', $goat)
            ->with('success', 'Penjualan kambing tersimpan. QR dilepas dan siap dipasangkan ulang.');
    }

    public function assignTag(Request $request, Goat $goat, GoatTagService $tags): RedirectResponse
    {
        $data = $request->validate(['tag_id' => ['required', 'integer', 'exists:goat_tags,id']]);
        $tag = GoatTag::query()->findOrFail($data['tag_id']);
        $tags->assign($tag, $goat);

        return back()->with('success', 'QR '.$tag->code.' sekarang mengarah ke '.$goat->display_name.'.');
    }

    public function storeWeight(Request $request, Goat $goat): RedirectResponse
    {
        $data = $request->validate([
            'weighed_at' => ['required', 'date', 'before_or_equal:today'],
            'weight_kg' => ['required', 'numeric', 'min:1', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
            'youtube_url' => $this->youtubeRules(),
        ]);
        $goat->weightLogs()->create($data);

        return back()->with('success', 'Bobot kambing berhasil dicatat.');
    }

    public function destroyWeight(Goat $goat, int $weightLog): RedirectResponse
    {
        $goat->weightLogs()->findOrFail($weightLog)->delete();

        return back()->with('success', 'Catatan bobot kambing dihapus.');
    }

    public function storeHealth(Request $request, Goat $goat): RedirectResponse
    {
        $data = $request->validate([
            'recorded_at' => ['required', 'date', 'before_or_equal:today'],
            'category' => ['required', 'in:illness,vaccination,medication,care'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'youtube_url' => $this->youtubeRules(),
        ]);
        $goat->healthRecords()->create($data);

        return back()->with('success', 'Catatan perawatan kambing berhasil disimpan.');
    }

    public function destroyHealth(Goat $goat, int $healthRecord): RedirectResponse
    {
        $goat->healthRecords()->findOrFail($healthRecord)->delete();

        return back()->with('success', 'Catatan perawatan kambing dihapus.');
    }

    private function youtubeRules(): array
    {
        return [
            'nullable',
            'url:http,https',
            'max:255',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value && ! YouTube::embed($value)) {
                    $fail('Masukkan tautan video YouTube yang valid.');
                }
            },
        ];
    }

    private function validatedGoat(Request $request, ?Goat $goat = null): array
    {
        return $request->validate([
            'tag_number' => ['required', 'string', 'max:80', 'unique:goats,tag_number,'.$goat?->id],
            'name' => ['nullable', 'string', 'max:100'],
            'breed' => ['required', 'string', 'max:100'],
            'gender' => ['required', 'in:jantan,betina'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'arrived_at' => ['required', 'date', 'before_or_equal:today'],
            'price_min' => ['nullable', 'integer', 'min:0', 'max:999999999999', 'required_with:price_max'],
            'price_max' => ['nullable', 'integer', 'min:0', 'max:999999999999', 'gte:price_min', 'required_with:price_min'],
            'price' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'initial_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer', 'exists:goat_photos,id'],
            'goat_tag_id' => [$goat ? 'prohibited' : 'nullable', 'integer', 'exists:goat_tags,id'],
        ]);
    }

    private function normalizePrices(array &$data): void
    {
        if (isset($data['price']) && ! isset($data['price_min']) && ! isset($data['price_max'])) {
            $data['price_min'] = $data['price'];
            $data['price_max'] = $data['price'];
        }
        $data['price'] = isset($data['price_min'], $data['price_max']) && $data['price_min'] === $data['price_max']
            ? $data['price_min']
            : null;
    }

    private function storePhotos(Goat $goat, array $photos): void
    {
        $sortOrder = (int) $goat->photos()->max('sort_order') + 1;
        foreach ($photos as $photo) {
            if (! $photo instanceof UploadedFile) {
                continue;
            }
            $photoPath = $photo->store('goats', 'public');
            throw_unless(is_string($photoPath), new \RuntimeException('Foto kambing gagal disimpan.'));
            $goat->photos()->create(['photo_path' => $photoPath, 'sort_order' => $sortOrder++]);
        }
    }
}
