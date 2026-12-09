<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Salary;
use App\Models\SalaryPayment;
use App\Models\Staff;
use App\Services\FinancialService;
use App\Services\NumberSequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        private readonly FinancialService $financialService
    ) {}

    public function index(Request $request): View
    {
        $query = Staff::query()->orderBy('full_name');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $staffList = $query->paginate(15)->withQueryString();

        return view('staff.index', compact('staffList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'designation' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive,terminated'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('staff-photos', 'public')
            : null;

        $staff = Staff::create([
            'employee_code' => NumberSequenceService::nextEmployeeCode(),
            'full_name' => $validated['full_name'],
            'father_name' => $validated['father_name'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
            'designation' => $validated['designation'],
            'department' => $validated['department'] ?? null,
            'joining_date' => $validated['joining_date'],
            'base_salary' => $validated['base_salary'],
            'photo_path' => $photoPath,
            'status' => $validated['status'],
        ]);

        ActivityLog::record('created', 'staff', "Added staff member {$staff->full_name} ({$staff->employee_code})", $staff);

        return redirect()->route('staff.show', $staff)->with('success', "Staff {$staff->full_name} added.");
    }

    public function show(Staff $staff): View
    {
        $staff->load([
            'attendances' => fn ($q) => $q->latest('attendance_date')->limit(30),
            'salaries' => fn ($q) => $q->latest('salary_month'),
            'salaryPayments' => fn ($q) => $q->latest('payment_date'),
        ]);

        return view('staff.show', compact('staff'));
    }

    public function update(Request $request, Staff $staff): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'designation' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive,terminated'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('staff-photos', 'public');
        }

        $staff->update(collect($validated)->except('photo')->all());

        return back()->with('success', 'Employee updated successfully.');
    }

    public function attendance(Request $request): View
    {
        $date = $request->input('date', now()->toDateString());
        $month = $request->input('month', now()->format('Y-m'));

        $staffList = Staff::query()->where('status', 'active')->orderBy('full_name')->get();
        $todayRecords = Attendance::query()->whereDate('attendance_date', $date)->get()->keyBy('staff_id');

        $monthlySummary = Attendance::query()
            ->where('attendance_date', 'like', $month.'%')
            ->get()
            ->groupBy('staff_id');

        return view('staff.attendance', compact('staffList', 'todayRecords', 'date', 'month', 'monthlySummary'));
    }

    public function saveAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', 'in:present,absent,half_day,leave'],
            'records.*.check_in_time' => ['nullable', 'string'],
            'records.*.check_out_time' => ['nullable', 'string'],
            'records.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated['records'] as $staffId => $row) {
            Attendance::updateOrCreate(
                [
                    'staff_id' => (int) $staffId,
                    'attendance_date' => $validated['attendance_date'],
                ],
                [
                    'status' => $row['status'],
                    'check_in_time' => $row['check_in_time'] ?: null,
                    'check_out_time' => $row['check_out_time'] ?: null,
                    'notes' => $row['notes'] ?? null,
                    'marked_by' => Auth::id(),
                ]
            );
        }

        return back()->with('success', "Attendance saved for {$validated['attendance_date']}.");
    }

    public function salaries(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $salaries = Salary::with('staff')->where('salary_month', $month)->orderBy('id')->get();
        $staffList = Staff::query()->where('status', 'active')->orderBy('full_name')->get();
        $recentPayments = SalaryPayment::with(['staff', 'paidBy'])->latest('payment_date')->limit(15)->get();

        return view('staff.salaries', compact('salaries', 'month', 'staffList', 'recentPayments'));
    }

    public function generateSalaries(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'salary_month' => ['required', 'date_format:Y-m'],
        ]);

        $month = $validated['salary_month'];
        $activeStaff = Staff::query()->where('status', 'active')->get();

        foreach ($activeStaff as $member) {
            Salary::firstOrCreate(
                [
                    'staff_id' => $member->id,
                    'salary_month' => $month,
                ],
                [
                    'base_salary' => $member->base_salary,
                    'bonus' => 0,
                    'deductions' => 0,
                    'advance_deducted' => 0,
                    'net_salary' => $member->base_salary,
                    'paid_amount' => 0,
                    'remaining_amount' => $member->base_salary,
                    'status' => 'unpaid',
                ]
            );
        }

        return redirect()->route('staff.salaries', ['month' => $month])->with('success', "Monthly payroll generated for {$month}.");
    }

    public function paySalary(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'salary_id' => ['nullable', 'exists:salaries,id'],
            'payment_date' => ['required', 'date'],
            'payment_type' => ['required', 'in:salary,advance'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank_transfer,jazzcash,easypaisa'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $staff = Staff::findOrFail($validated['staff_id']);
        $salary = ! empty($validated['salary_id']) ? Salary::find($validated['salary_id']) : null;

        $payment = $this->financialService->recordSalaryPayment($staff, $validated, $salary);

        return back()->with('success', "Salary payment {$payment->payment_number} recorded and logged to expenses.");
    }
}
