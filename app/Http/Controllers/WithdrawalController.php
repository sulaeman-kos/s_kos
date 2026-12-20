<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Profile;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    public function index()
    {
        $profile = Profile::first();
        $requests = WithdrawalRequest::with(['owner', 'processor'])->latest()->paginate(25);

        return view('admin.withdrawals.index', compact('requests', 'profile'));
    }

    public function ownerIndex()
    {
        $owner = auth()->user();
        $profile = Profile::first();
        $earned = (int) Payment::where('owner_id', $owner->id)->where('status', 'paid')->sum(DB::raw('COALESCE(owner_amount, gross_amount)'));
        $reserved = (int) WithdrawalRequest::where('owner_id', $owner->id)
            ->whereIn('status', ['pending', 'paid'])
            ->sum('amount');
        $availableBalance = max(0, $earned - $reserved);
        $requests = $owner->withdrawalRequests()->latest()->get();

        return view('owner.withdrawals.index', compact('profile', 'availableBalance', 'earned', 'requests'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:160'],
            'account_number' => ['required', 'string', 'max:80'],
        ]);

        $result = DB::transaction(function () use ($validated, $request) {
            $owner = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $earned = (int) Payment::where('owner_id', $owner->id)->where('status', 'paid')->sum(DB::raw('COALESCE(owner_amount, gross_amount)'));
            $reserved = (int) WithdrawalRequest::where('owner_id', $owner->id)
                ->whereIn('status', ['pending', 'paid'])
                ->sum('amount');
            $availableBalance = max(0, $earned - $reserved);

            if ($validated['amount'] > $availableBalance) {
                return false;
            }

            WithdrawalRequest::create([
                ...$validated,
                'owner_id' => $owner->id,
            ]);

            return true;
        });

        if (! $result) {
            return back()->withErrors(['amount' => 'Jumlah penarikan melebihi saldo yang tersedia.'])->withInput();
        }

        return redirect()->route('owner.withdrawals.index')->with('success', 'Permintaan penarikan dikirim untuk ditinjau admin.');
    }

    public function update(Request $request, WithdrawalRequest $withdrawal)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:paid,rejected'],
            'transfer_reference' => ['nullable', 'required_if:status,paid', 'string', 'max:255'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($withdrawal, $validated, $request): void {
            $lockedWithdrawal = WithdrawalRequest::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedWithdrawal->status === 'pending', 409, 'Permintaan penarikan sudah diproses.');

            $lockedWithdrawal->update([
                'status' => $validated['status'],
                'transfer_reference' => $validated['transfer_reference'] ?? null,
                'admin_note' => $validated['admin_note'] ?? null,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);
        });

        return redirect()->route('admin.withdrawals.index')->with('success', 'Status penarikan berhasil diperbarui.');
    }
}
