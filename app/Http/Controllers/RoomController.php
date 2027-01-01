<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Room;
use App\Models\RoomImage;
use App\Models\RoomMaintenance;
use App\Models\RoomPricing;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $query = Room::with(['hotel', 'roomType', 'images'])->orderBy('room_number');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('room_number', 'like', "%{$search}%")
                    ->orWhere('room_name', 'like', "%{$search}%")
                    ->orWhere('room_info', 'like', "%{$search}%")
                    ->orWhere('floor', 'like', "%{$search}%")
                    ->orWhereHas('hotel', fn ($hq) => $hq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($hotelId = $request->input('hotel_id')) {
            $query->where('hotel_id', $hotelId);
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($typeId = $request->input('room_type_id')) {
            $query->where('room_type_id', $typeId);
        }

        $rooms = $query->paginate(20)->withQueryString();
        $roomTypes = RoomType::query()->orderBy('name')->get();
        $hotels = Hotel::query()->orderBy('name')->get();

        $summary = [
            'total' => Room::query()->where('is_active', true)->count(),
            'available' => Room::query()->where('is_active', true)->where('status', 'available')->count(),
            'occupied' => Room::query()->where('is_active', true)->where('status', 'occupied')->count(),
            'cleaning' => Room::query()->where('is_active', true)->where('status', 'cleaning')->count(),
            'maintenance' => Room::query()->where('is_active', true)->whereIn('status', ['maintenance', 'out_of_order'])->count(),
        ];

        return view('rooms.index', compact('rooms', 'roomTypes', 'hotels', 'summary'));
    }

    public function calendar(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $hotelId = $request->input('hotel_id');
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $daysInMonth = $start->daysInMonth;

        $rooms = Room::with([
            'hotel',
            'roomType',
            'bookings' => function ($q) use ($start, $end): void {
                $q->with('guest')
                    ->whereIn('status', ['reserved', 'checked_in', 'checked_out'])
                    ->where('check_in_date', '<=', $end->toDateString())
                    ->where('check_out_date', '>=', $start->toDateString());
            },
        ])
            ->where('is_active', true)
            ->when($hotelId, fn ($q) => $q->where('hotel_id', $hotelId))
            ->orderBy('room_number')
            ->get();

        $hotels = Hotel::query()->orderBy('name')->get();

        return view('rooms.calendar', compact('rooms', 'hotels', 'hotelId', 'start', 'daysInMonth', 'month'));
    }

    public function create(Request $request): View
    {
        $roomTypes = RoomType::query()->where('is_active', true)->orderBy('name')->get();
        $hotels = Hotel::query()->orderBy('name')->get();
        $selectedHotelId = $request->query('hotel_id');

        return view('rooms.create', compact('roomTypes', 'hotels', 'selectedHotelId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $hotelId = $request->input('hotel_id') ?: null;

        $validated = $request->validate([
            'hotel_id' => ['nullable', 'exists:hotels,id'],
            'room_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rooms', 'room_number')->where(fn ($q) => $hotelId ? $q->where('hotel_id', $hotelId) : $q->whereNull('hotel_id')),
            ],
            'room_name' => ['required', 'string', 'max:255'],
            'room_info' => ['nullable', 'string', 'max:120'],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'floor' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'num_beds' => ['required', 'integer', 'min:1', 'max:50'],
            'extra_bed_available' => ['nullable', 'boolean'],
            'extra_bed_price' => ['required', 'numeric', 'min:0'],
            'regular_price' => ['required', 'numeric', 'min:0'],
            'seasonal_price' => ['nullable', 'numeric', 'min:0'],
            'is_seasonal_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
            'facilities' => ['nullable', 'string'],
            'status' => ['required', 'in:available,occupied,reserved,cleaning,maintenance,out_of_order'],
            'cleaning_status' => ['required', 'in:clean,dirty,cleaning_in_progress'],
            'images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $facilities = ! empty($validated['facilities'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['facilities']))))
            : [];

        $room = Room::create([
            'hotel_id' => $hotelId,
            'room_number' => $validated['room_number'],
            'room_name' => $validated['room_name'],
            'room_info' => $validated['room_info'] ?? null,
            'room_type_id' => $validated['room_type_id'],
            'floor' => $validated['floor'],
            'capacity' => $validated['capacity'],
            'num_beds' => $validated['num_beds'],
            'extra_bed_available' => $request->boolean('extra_bed_available'),
            'extra_bed_price' => $validated['extra_bed_price'],
            'regular_price' => $validated['regular_price'],
            'seasonal_price' => $validated['seasonal_price'] ?? null,
            'is_seasonal_active' => $request->boolean('is_seasonal_active'),
            'description' => $validated['description'] ?? null,
            'facilities' => $facilities,
            'status' => $validated['status'],
            'cleaning_status' => $validated['cleaning_status'],
            'is_active' => true,
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $idx => $file) {
                $path = $file->store('rooms', 'public');
                RoomImage::create([
                    'room_id' => $room->id,
                    'image_path' => $path,
                    'is_primary' => $idx === 0,
                ]);
            }
        }

        ActivityLog::record('created', 'rooms', "Created Room {$room->room_number}", $room);

        return redirect()->route('rooms.show', $room)->with('success', "Room {$room->room_number} created successfully.");
    }

    public function show(Room $room): View
    {
        $room->load(['hotel', 'roomType', 'images', 'pricings', 'maintenances.creator']);

        $bookingHistory = Booking::with(['guest', 'hotel'])
            ->where('room_id', $room->id)
            ->latest('id')
            ->paginate(10);

        $totalRevenue = (float) Booking::query()
            ->where('room_id', $room->id)
            ->where('status', '!=', 'cancelled')
            ->sum('paid_amount');

        $totalBookings = Booking::query()
            ->where('room_id', $room->id)
            ->where('status', '!=', 'cancelled')
            ->count();

        return view('rooms.show', compact('room', 'bookingHistory', 'totalRevenue', 'totalBookings'));
    }

    public function edit(Room $room): View
    {
        $room->load('images');
        $roomTypes = RoomType::query()->where('is_active', true)->orderBy('name')->get();
        $hotels = Hotel::query()->orderBy('name')->get();

        return view('rooms.edit', compact('room', 'roomTypes', 'hotels'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $hotelId = $request->input('hotel_id') ?: null;

        $validated = $request->validate([
            'hotel_id' => ['nullable', 'exists:hotels,id'],
            'room_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rooms', 'room_number')
                    ->where(fn ($q) => $hotelId ? $q->where('hotel_id', $hotelId) : $q->whereNull('hotel_id'))
                    ->ignore($room->id),
            ],
            'room_name' => ['required', 'string', 'max:255'],
            'room_info' => ['nullable', 'string', 'max:120'],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'floor' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'num_beds' => ['required', 'integer', 'min:1', 'max:50'],
            'extra_bed_available' => ['nullable', 'boolean'],
            'extra_bed_price' => ['required', 'numeric', 'min:0'],
            'regular_price' => ['required', 'numeric', 'min:0'],
            'seasonal_price' => ['nullable', 'numeric', 'min:0'],
            'is_seasonal_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
            'facilities' => ['nullable', 'string'],
            'status' => ['required', 'in:available,occupied,reserved,cleaning,maintenance,out_of_order'],
            'cleaning_status' => ['required', 'in:clean,dirty,cleaning_in_progress'],
            'images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $facilities = ! empty($validated['facilities'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['facilities']))))
            : [];

        $room->update([
            'hotel_id' => $hotelId,
            'room_number' => $validated['room_number'],
            'room_name' => $validated['room_name'],
            'room_info' => $validated['room_info'] ?? null,
            'room_type_id' => $validated['room_type_id'],
            'floor' => $validated['floor'],
            'capacity' => $validated['capacity'],
            'num_beds' => $validated['num_beds'],
            'extra_bed_available' => $request->boolean('extra_bed_available'),
            'extra_bed_price' => $validated['extra_bed_price'],
            'regular_price' => $validated['regular_price'],
            'seasonal_price' => $validated['seasonal_price'] ?? null,
            'is_seasonal_active' => $request->boolean('is_seasonal_active'),
            'description' => $validated['description'] ?? null,
            'facilities' => $facilities,
            'status' => $validated['status'],
            'cleaning_status' => $validated['cleaning_status'],
        ]);

        if ($request->hasFile('images')) {
            $hasPrimary = $room->images()->where('is_primary', true)->exists();
            foreach ($request->file('images') as $idx => $file) {
                $path = $file->store('rooms', 'public');
                RoomImage::create([
                    'room_id' => $room->id,
                    'image_path' => $path,
                    'is_primary' => ! $hasPrimary && $idx === 0,
                ]);
            }
        }

        ActivityLog::record('updated', 'rooms', "Updated Room {$room->room_number}", $room);

        return redirect()->route('rooms.show', $room)->with('success', "Room {$room->room_number} updated.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        if (! $room->canBeDeleted()) {
            return back()->with('error', "Room {$room->room_number} cannot be deleted because it has linked booking or maintenance records.");
        }

        $roomNumber = $room->room_number;
        $room->delete();
        ActivityLog::record('deleted', 'rooms', "Deleted Room {$roomNumber}", $room);

        return redirect()->route('rooms.index')->with('success', "Room {$roomNumber} deleted.");
    }

    public function destroyImage(Room $room, RoomImage $image): RedirectResponse
    {
        if ((int) $image->room_id !== (int) $room->id) {
            abort(404);
        }

        if ($image->image_path && Storage::disk('public')->exists($image->image_path)) {
            Storage::disk('public')->delete($image->image_path);
        }
        $image->delete();

        return back()->with('success', 'Room image removed.');
    }

    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,occupied,reserved,cleaning,maintenance,out_of_order'],
            'cleaning_status' => ['required', 'in:clean,dirty,cleaning_in_progress'],
        ]);

        $room->update($validated);
        ActivityLog::record('status_changed', 'rooms', "Updated Room {$room->room_number} status to {$validated['status']}", $room);

        return back()->with('success', "Room {$room->room_number} status updated.");
    }

    public function storeMaintenance(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'reported_date' => ['required', 'date'],
            'technician_name' => ['nullable', 'string', 'max:120'],
            'mark_room_maintenance' => ['nullable', 'boolean'],
        ]);

        RoomMaintenance::create([
            'room_id' => $room->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'cost' => $validated['cost'] ?? 0,
            'reported_date' => $validated['reported_date'],
            'status' => 'pending',
            'technician_name' => $validated['technician_name'] ?? null,
            'created_by' => Auth::id(),
        ]);

        if ($request->boolean('mark_room_maintenance')) {
            $room->update(['status' => 'maintenance']);
        }

        return back()->with('success', 'Maintenance record added.');
    }

    public function resolveMaintenance(Room $room, RoomMaintenance $maintenance): RedirectResponse
    {
        $maintenance->update([
            'status' => 'completed',
            'resolved_date' => now()->toDateString(),
        ]);

        if ($room->status === 'maintenance') {
            $room->update(['status' => 'available', 'cleaning_status' => 'clean']);
        }

        return back()->with('success', 'Maintenance marked as completed.');
    }

    public function storeSeasonalPricing(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'season_name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        RoomPricing::create([
            'room_id' => $room->id,
            'room_type_id' => $room->room_type_id,
            'season_name' => $validated['season_name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'price' => $validated['price'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Seasonal pricing rule added.');
    }

    public function storeRoomType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:room_types,name'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'default_capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);

        RoomType::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'base_price' => $validated['base_price'],
            'default_capacity' => $validated['default_capacity'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Room category added successfully.');
    }
}
