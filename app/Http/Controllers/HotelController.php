<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Hotel;
use App\Services\NumberSequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HotelController extends Controller
{
    public function index(Request $request): View
    {
        $query = Hotel::query()
            ->withCount([
                'rooms as total_rooms_count' => fn ($q) => $q->where('is_active', true),
                'rooms as available_rooms_count' => fn ($q) => $q->where('is_active', true)->whereIn('status', ['available', 'reserved']),
                'rooms as occupied_rooms_count' => fn ($q) => $q->where('is_active', true)->where('status', 'occupied'),
                'bookings as bookings_count' => fn ($q) => $q->where('status', '!=', 'cancelled'),
            ]);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('hotel_code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        $sort = $request->input('sort', 'name');
        match ($sort) {
            'latest' => $query->latest('id'),
            'rooms' => $query->orderByDesc('total_rooms_count'),
            default => $query->orderBy('name'),
        };

        $hotels = $query->paginate(12)->withQueryString();

        $summary = [
            'total' => Hotel::query()->count(),
            'active' => Hotel::query()->where('status', 'active')->count(),
            'maintenance' => Hotel::query()->where('status', 'maintenance')->count(),
            'inactive' => Hotel::query()->where('status', 'inactive')->count(),
        ];

        return view('hotels.index', compact('hotels', 'summary'));
    }

    public function create(): View
    {
        $nextHotelCode = NumberSequenceService::nextHotelCode();

        return view('hotels.create', compact('nextHotelCode'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:hotels,name'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive,maintenance'],
            'remarks' => ['nullable', 'string'],
            'is_default' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('hotels', 'public');
        }

        if ($request->boolean('is_default')) {
            Hotel::query()->update(['is_default' => false]);
        }

        $hotel = Hotel::create([
            'hotel_code' => NumberSequenceService::nextHotelCode(),
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
            'is_default' => $request->boolean('is_default'),
            'created_by' => Auth::id(),
        ]);

        ActivityLog::record('created', 'hotels', "Created hotel {$hotel->name} ({$hotel->hotel_code})", $hotel);

        return redirect()->route('hotels.show', $hotel)->with('success', "Hotel {$hotel->name} created successfully.");
    }

    public function show(Hotel $hotel): View
    {
        $hotel->load([
            'rooms.roomType',
            'rooms.images',
        ]);

        $recentBookings = $hotel->bookings()
            ->with(['guest', 'room'])
            ->latest('id')
            ->paginate(10);

        $stats = [
            'total_rooms' => $hotel->rooms()->where('is_active', true)->count(),
            'available_rooms' => $hotel->rooms()->where('is_active', true)->whereIn('status', ['available', 'reserved'])->count(),
            'occupied_rooms' => $hotel->rooms()->where('is_active', true)->where('status', 'occupied')->count(),
            'total_bookings' => $hotel->bookings()->where('status', '!=', 'cancelled')->count(),
            'total_receivable' => (float) $hotel->bookings()->where('status', '!=', 'cancelled')->sum('total_amount'),
            'total_received' => (float) $hotel->bookings()->where('status', '!=', 'cancelled')->sum('paid_amount'),
        ];

        return view('hotels.show', compact('hotel', 'recentBookings', 'stats'));
    }

    public function edit(Hotel $hotel): View
    {
        return view('hotels.edit', compact('hotel'));
    }

    public function update(Request $request, Hotel $hotel): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:hotels,name,'.$hotel->id],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive,maintenance'],
            'remarks' => ['nullable', 'string'],
            'is_default' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $imagePath = $hotel->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('hotels', 'public');
        }

        if ($request->boolean('is_default')) {
            Hotel::query()->where('id', '!=', $hotel->id)->update(['is_default' => false]);
        }

        $hotel->update([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
            'is_default' => $request->boolean('is_default'),
        ]);

        ActivityLog::record('updated', 'hotels', "Updated hotel {$hotel->name}", $hotel);

        return redirect()->route('hotels.show', $hotel)->with('success', "Hotel {$hotel->name} updated successfully.");
    }

    public function destroy(Hotel $hotel): RedirectResponse
    {
        if (! $hotel->canBeDeleted()) {
            return back()->with('error', "Hotel {$hotel->name} cannot be deleted because it has linked rooms, bookings, or ledger transactions.");
        }

        $name = $hotel->name;
        $hotel->delete();
        ActivityLog::record('deleted', 'hotels', "Deleted hotel {$name}", $hotel);

        return redirect()->route('hotels.index')->with('success', "Hotel {$name} deleted successfully.");
    }
}
