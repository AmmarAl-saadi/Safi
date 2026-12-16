<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeTransaction;
use App\Models\Expense;
use App\Models\Income;
use App\Models\TreasuryTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $employees = Employee::query()
            ->when($search, function ($q, $term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('job_title', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            })
            ->when($status, fn ($q, $v) => $q->where('status', $v))
            ->withCount('transactions')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $totalMonthlySalaries = (float) Employee::where('status', 'active')->sum('salary');
        $totalEmployeesCount = Employee::count();
        $activeEmployeesCount = Employee::where('status', 'active')->count();

        // Total payments this month (salaries + advances + bonuses)
        $startOfMonth = Carbon::today('Asia/Amman')->startOfMonth()->toDateString();
        $endOfMonth = Carbon::today('Asia/Amman')->endOfMonth()->toDateString();

        $thisMonthPaid = (float) EmployeeTransaction::whereBetween('date', [$startOfMonth, $endOfMonth])
            ->whereIn('type', ['salary', 'advance', 'bonus'])
            ->sum('amount');

        return view('employees.index', compact(
            'employees',
            'search',
            'status',
            'totalMonthlySalaries',
            'totalEmployeesCount',
            'activeEmployeesCount',
            'thisMonthPaid'
        ));
    }

    public function create(): View
    {
        return view('employees.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'salary' => ['required', 'numeric', 'min:0'],
            'hire_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,on_leave,terminated'],
            'notes' => ['nullable', 'string'],
        ]);

        Employee::create($validated);

        return redirect()->route('employees.index')->with('success', __('تمت إضافة الموظف بنجاح'));
    }

    public function show(Employee $employee): View
    {
        $transactions = $employee->transactions()
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15);

        $totalSalaries = (float) $employee->transactions()->where('type', 'salary')->sum('amount');
        $totalAdvances = (float) $employee->transactions()->where('type', 'advance')->sum('amount');
        $totalBonuses = (float) $employee->transactions()->where('type', 'bonus')->sum('amount');
        $totalDeductions = (float) $employee->transactions()->where('type', 'deduction')->sum('amount');

        return view('employees.show', compact(
            'employee',
            'transactions',
            'totalSalaries',
            'totalAdvances',
            'totalBonuses',
            'totalDeductions'
        ));
    }

    public function edit(Employee $employee): View
    {
        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'salary' => ['required', 'numeric', 'min:0'],
            'hire_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,on_leave,terminated'],
            'notes' => ['nullable', 'string'],
        ]);

        $employee->update($validated);

        return redirect()->route('employees.show', $employee)->with('success', __('تم تحديث بيانات الموظف بنجاح'));
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()->route('employees.index')->with('success', __('تم حذف الموظف بنجاح'));
    }

    /**
     * Record a financial transaction for an employee (Salary, Advance, Bonus, Deduction)
     * Automatically syncs with Expenses table and Treasury Cash Out!
     */
    public function storeTransaction(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:salary,advance,bonus,deduction'],
            'amount' => ['required', 'numeric', 'min:0.001'],
            'date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,cliq,cheque,bank'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $employee) {
            $notesDetail = ! empty($validated['notes']) ? ' | '.$validated['notes'] : '';

            $typeTitle = match ($validated['type']) {
                'salary' => 'راتب شهر للموظف: '.$employee->name.' ('.($employee->job_title ?: 'موظف').' - راتب أساسي: '.number_format($employee->salary, 3).' JOD)',
                'advance' => 'سلفة موظف: '.$employee->name.' ('.($employee->job_title ?: 'موظف').')',
                'bonus' => 'مكافأة / حافز للموظف: '.$employee->name.' ('.($employee->job_title ?: 'موظف').')',
                'deduction' => 'خصم إداري من الموظف: '.$employee->name.' ('.($employee->job_title ?: 'موظف').')',
            };

            $expenseId = null;
            $treasuryTxId = null;

            // If it's cash outflow (Salary, Advance, Bonus) -> Record in Expenses & Treasury
            if (in_array($validated['type'], ['salary', 'advance', 'bonus'])) {
                // 1. Create Expense so it affects net profit in reports with full details
                $expenseNotes = 'الموظف: '.$employee->name.($employee->phone ? ' | هاتف: '.$employee->phone : '').($employee->job_title ? ' | المسمى: '.$employee->job_title : '').$notesDetail;

                $expense = Expense::create([
                    'title' => $typeTitle,
                    'amount' => $validated['amount'],
                    'date' => $validated['date'],
                    'notes' => $expenseNotes,
                ]);
                $expenseId = $expense->id;

                // 2. Create Treasury Transaction so it deducts from physical cash box
                $treasury = TreasuryTransaction::create([
                    'type' => 'out',
                    'amount' => $validated['amount'],
                    'payment_method' => in_array($validated['payment_method'], ['cash', 'cliq', 'cheque']) ? $validated['payment_method'] : 'cash',
                    'status' => 'completed',
                    'category' => 'expense',
                    'related_id' => $expenseId,
                    'title' => $typeTitle,
                    'date' => $validated['date'],
                    'notes' => 'صرف مستحقات موظف - '.$employee->name.$notesDetail,
                ]);
                $treasuryTxId = $treasury->id;
            } elseif ($validated['type'] === 'deduction') {
                // A deduction is an administrative deduction that reduces expenses or is recorded as a deduction credit
                // We create a corresponding record with clear title so it appears in financial audit
                $expenseNotes = 'خصم إداري من مستحقات الموظف: '.$employee->name.($employee->phone ? ' | هاتف: '.$employee->phone : '').$notesDetail;

                $income = Income::create([
                    'title' => $typeTitle,
                    'amount' => $validated['amount'],
                    'date' => $validated['date'],
                    'notes' => $expenseNotes,
                ]);

                // Also deposit back into treasury if deduction was recovered cash
                $treasury = TreasuryTransaction::create([
                    'type' => 'in',
                    'amount' => $validated['amount'],
                    'payment_method' => in_array($validated['payment_method'], ['cash', 'cliq', 'cheque']) ? $validated['payment_method'] : 'cash',
                    'status' => 'completed',
                    'category' => 'income',
                    'related_id' => $income->id,
                    'title' => $typeTitle,
                    'date' => $validated['date'],
                    'notes' => 'استرداد وقيد خصم إداري من الموظف: '.$employee->name,
                ]);
                $treasuryTxId = $treasury->id;
            }

            // Create Employee Transaction Record
            EmployeeTransaction::create([
                'employee_id' => $employee->id,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'date' => $validated['date'],
                'payment_method' => $validated['payment_method'],
                'expense_id' => $expenseId,
                'treasury_transaction_id' => $treasuryTxId,
                'notes' => $validated['notes'],
            ]);
        });

        return redirect()->route('employees.show', $employee)->with('success', __('تم تسجيل الحركة المالية وخصمها من الصندوق والمصاريف بنجاح'));
    }

    public function destroyTransaction(EmployeeTransaction $transaction): RedirectResponse
    {
        $employeeId = $transaction->employee_id;

        DB::transaction(function () use ($transaction) {
            // Delete linked expense if any
            if ($transaction->expense_id) {
                Expense::find($transaction->expense_id)?->delete();
            }

            // Delete linked treasury transaction if any
            if ($transaction->treasury_transaction_id) {
                TreasuryTransaction::find($transaction->treasury_transaction_id)?->delete();
            }

            $transaction->delete();
        });

        return redirect()->route('employees.show', $employeeId)->with('success', __('تم حذف الحركة المالية واسترجاع قيمتها بنجاح'));
    }
}
