<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Setting;
use App\Services\ExcelExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PoliceReportController extends Controller
{
    public function __construct(
        private readonly ExcelExportService $excelExportService
    ) {}

    public function index(Request $request): View
    {
        $data = $this->buildPoliceRegister($request);

        return view('reports.police', $data);
    }

    public function pdf(Request $request): Response
    {
        $data = $this->buildPoliceRegister($request);
        $data['appSettings'] = Setting::getAllCached();

        $pdf = Pdf::loadView('reports.police-pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download('police-guest-register-'.now()->format('Ymd').'.pdf');
    }

    public function excel(Request $request): StreamedResponse
    {
        $data = $this->buildPoliceRegister($request);
        $headers = array_values($data['activeColumns']);
        $rows = [];

        foreach ($data['records'] as $row) {
            $line = [];
            foreach (array_keys($data['activeColumns']) as $colKey) {
                $line[] = $row[$colKey] ?? '-';
            }
            $rows[] = $line;
        }

        return $this->excelExportService->download(
            'police-guest-register-'.now()->format('Ymd').'.xlsx',
            'Police Guest Registration Report',
            $headers,
            $rows
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPoliceRegister(Request $request): array
    {
        $fromDate = $request->input('from_date', now()->subDays(7)->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $search = $request->string('search')->trim()->toString();
        $cnic = $request->string('cnic')->trim()->toString();
        $roomNumber = $request->string('room_number')->trim()->toString();

        $allColumnLabels = [
            'booking_number' => 'Booking ID',
            'guest_name' => 'Guest Name',
            'father_husband_name' => 'Father / Husband Name',
            'cnic' => 'CNIC Number',
            'phone' => 'Phone Number',
            'address' => 'Permanent Address',
            'nationality' => 'Nationality',
            'passport_number' => 'Passport No.',
            'room_number' => 'Room No.',
            'check_in_date' => 'Check-In Date',
            'check_out_date' => 'Check-Out Date',
        ];

        $configuredKeys = json_decode((string) Setting::getValue('police_report_columns', '[]'), true);
        if (! is_array($configuredKeys) || empty($configuredKeys)) {
            $configuredKeys = array_keys($allColumnLabels);
        }

        $activeColumns = [];
        foreach ($configuredKeys as $key) {
            if (isset($allColumnLabels[$key])) {
                $activeColumns[$key] = $allColumnLabels[$key];
            }
        }

        $bookings = Booking::with(['guest', 'guests', 'room'])
            ->whereIn('status', ['reserved', 'checked_in', 'checked_out'])
            ->whereBetween('check_in_date', [$fromDate, $toDate])
            ->when($roomNumber, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('room_number', 'like', "%{$roomNumber}%")))
            ->when($search, function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('booking_number', 'like', "%{$search}%")
                        ->orWhereHas('guest', fn ($gq) => $gq->where('full_name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('guests', fn ($gq) => $gq->where('full_name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            })
            ->when($cnic, function ($q) use ($cnic): void {
                $q->where(function ($sub) use ($cnic): void {
                    $sub->whereHas('guest', fn ($gq) => $gq->where('cnic', 'like', "%{$cnic}%"))
                        ->orWhereHas('guests', fn ($gq) => $gq->where('cnic', 'like', "%{$cnic}%"));
                });
            })
            ->orderByDesc('check_in_date')
            ->get();

        $records = [];
        foreach ($bookings as $booking) {
            $guestList = $booking->guests->isNotEmpty() ? $booking->guests : collect([$booking->guest])->filter();
            foreach ($guestList as $guest) {
                $records[] = [
                    'booking_number' => $booking->booking_number,
                    'guest_name' => $guest->full_name,
                    'father_husband_name' => $guest->father_husband_name ?? '-',
                    'cnic' => $guest->cnic ?? '-',
                    'phone' => $guest->phone,
                    'address' => $guest->address ?? '-',
                    'nationality' => $guest->nationality,
                    'passport_number' => $guest->passport_number ?? '-',
                    'room_number' => $booking->room?->room_number ?? ($booking->room_info ?: '-'),
                    'check_in_date' => $booking->check_in_date?->format('d-m-Y'),
                    'check_out_date' => $booking->check_out_date?->format('d-m-Y'),
                ];
            }
        }

        return [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'search' => $search,
            'cnic' => $cnic,
            'roomNumber' => $roomNumber,
            'activeColumns' => $activeColumns,
            'records' => $records,
            'policeStationName' => Setting::getValue('police_station_name', 'Local Police Station'),
        ];
    }
}
