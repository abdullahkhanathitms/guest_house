<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Guest;
use App\Models\GuestDocument;
use App\Services\NumberSequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $query = Guest::withCount('bookings')->latest('id');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('group_description', 'like', "%{$search}%")
                    ->orWhere('guest_code', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('passport_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($type = $request->string('guest_type')->trim()->toString()) {
            $query->where('guest_type', $type);
        }

        $guests = $query->paginate(15)->withQueryString();

        return view('guests.index', compact('guests'));
    }

    public function create(): View
    {
        $nextGuestCode = NumberSequenceService::nextGuestCode();

        return view('guests.create', compact('nextGuestCode'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'group_description' => ['nullable', 'string', 'max:255'],
            'is_group' => ['nullable', 'boolean'],
            'father_husband_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'visa_number' => ['nullable', 'string', 'max:80'],
            'visa_expiry' => ['nullable', 'date'],
            'guest_type' => ['required', 'in:local,foreign,corporate,vip,group'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'cnic_front' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'cnic_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $guest = Guest::create([
            'guest_code' => NumberSequenceService::nextGuestCode(),
            'full_name' => $validated['full_name'],
            'group_description' => $validated['group_description'] ?? null,
            'is_group' => $request->boolean('is_group') || $validated['guest_type'] === 'group',
            'father_husband_name' => $validated['father_husband_name'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'alternate_phone' => $validated['alternate_phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'country' => $validated['country'] ?: 'Saudi Arabia',
            'nationality' => $validated['nationality'] ?: 'International',
            'passport_number' => $validated['passport_number'] ?? null,
            'visa_number' => $validated['visa_number'] ?? null,
            'visa_expiry' => $validated['visa_expiry'] ?? null,
            'guest_type' => $validated['guest_type'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $this->storeSecureFiles($request, $guest);
        ActivityLog::record('created', 'guests', "Registered guest/group {$guest->full_name} ({$guest->guest_code})", $guest);

        return redirect()->route('guests.show', $guest)->with('success', "Guest / Group {$guest->full_name} registered successfully.");
    }

    public function show(Guest $guest): View
    {
        $guest->load([
            'documents',
            'bookings.room',
            'bookings.hotel',
            'payments.receipt',
            'refunds',
            'invoices',
            'ledgerEntries.hotel',
        ]);

        return view('guests.show', compact('guest'));
    }

    public function edit(Guest $guest): View
    {
        return view('guests.edit', compact('guest'));
    }

    public function update(Request $request, Guest $guest): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'group_description' => ['nullable', 'string', 'max:255'],
            'is_group' => ['nullable', 'boolean'],
            'father_husband_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'visa_number' => ['nullable', 'string', 'max:80'],
            'visa_expiry' => ['nullable', 'date'],
            'guest_type' => ['required', 'in:local,foreign,corporate,vip,group'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'cnic_front' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'cnic_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $payload = collect($validated)->except(['photo', 'cnic_front', 'cnic_back'])->all();
        $payload['is_group'] = $request->boolean('is_group') || $validated['guest_type'] === 'group';
        $payload['country'] = $validated['country'] ?: $guest->country;
        $payload['nationality'] = $validated['nationality'] ?: $guest->nationality;

        $guest->update($payload);
        $this->storeSecureFiles($request, $guest);

        ActivityLog::record('updated', 'guests', "Updated guest/group {$guest->full_name}", $guest);

        return redirect()->route('guests.show', $guest)->with('success', 'Guest / Group profile updated.');
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        if (! $guest->canBeDeleted()) {
            return back()->with('error', "Guest {$guest->full_name} cannot be deleted because they have linked bookings, payments, or ledger transactions.");
        }

        $name = $guest->full_name;
        $guest->delete();
        ActivityLog::record('deleted', 'guests', "Deleted guest/group {$name}", $guest);

        return redirect()->route('guests.index')->with('success', "Guest / Group {$name} deleted.");
    }

    public function uploadDocument(Request $request, Guest $guest): RedirectResponse
    {
        $validated = $request->validate([
            'document_type' => ['required', 'in:cnic_front,cnic_back,passport,visa,photo,other'],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $file = $request->file('document');
        $path = $file->store('guest-documents/'.$guest->id, 'local');

        GuestDocument::create([
            'guest_id' => $guest->id,
            'document_type' => $validated['document_type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_by' => Auth::id(),
        ]);

        return back()->with('success', 'Document uploaded securely.');
    }

    public function viewDocument(Guest $guest, string $type): StreamedResponse
    {
        $path = match ($type) {
            'photo' => $guest->photo_path,
            'cnic_front' => $guest->cnic_front_path,
            'cnic_back' => $guest->cnic_back_path,
            default => GuestDocument::query()
                ->where('guest_id', $guest->id)
                ->where('id', (int) $type)
                ->value('file_path'),
        };

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Document not found.');
        }

        return Storage::disk('local')->response($path);
    }

    private function storeSecureFiles(Request $request, Guest $guest): void
    {
        $updates = [];

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('guest-documents/'.$guest->id, 'local');
            $updates['photo_path'] = $path;
        }

        if ($request->hasFile('cnic_front')) {
            $path = $request->file('cnic_front')->store('guest-documents/'.$guest->id, 'local');
            $updates['cnic_front_path'] = $path;
        }

        if ($request->hasFile('cnic_back')) {
            $path = $request->file('cnic_back')->store('guest-documents/'.$guest->id, 'local');
            $updates['cnic_back_path'] = $path;
        }

        if (! empty($updates)) {
            $guest->update($updates);
        }
    }
}
