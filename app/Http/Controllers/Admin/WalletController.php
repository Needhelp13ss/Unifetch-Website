<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletRequest;
use App\Support\Wallet;
use App\Support\WalletRequests;
use Illuminate\Http\Request;
use RuntimeException;

/** The admin's own wallet (transaction fees) and the approval of everybody's top-ups and cash-outs. */
class WalletController extends Controller
{
    public function index(Request $request)
    {
        $admin = $request->user();

        return view('admin.wallet', [
            'balance' => (float) $admin->wallet_balance,
            'fees' => (float) $admin->walletTransactions()->where('type', 'fee')->sum('amount'),
            'pending' => WalletRequest::with('user')->where('status', 'pending')->oldest()->get(),
            'reviewed' => WalletRequest::with('user')->where('status', '!=', 'pending')->latest('reviewed_at')->limit(15)->get(),
            'transactions' => $admin->walletTransactions()->with('order')->limit(50)->get(),
        ]);
    }

    public function approve(Request $request, WalletRequest $walletRequest)
    {
        try {
            WalletRequests::approve($walletRequest, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $walletRequest->kind === 'topup'
            ? 'Top-up approved. The money was added to the wallet.'
            : 'Cash out approved. Send the money to ' . $walletRequest->user->name . ' (' . $walletRequest->method_label . ' ' . $walletRequest->account . ').');
    }

    public function reject(Request $request, WalletRequest $walletRequest)
    {
        try {
            WalletRequests::reject($walletRequest, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Request rejected.');
    }

    /** The admin takes out their own earnings. */
    public function withdraw(Request $request)
    {
        $balance = (float) $request->user()->wallet_balance;
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:1', 'max:' . $balance]], [
            'amount.max' => 'You only have ' . \App\Support\Money::format($balance) . ' in the admin wallet.',
        ]);

        Wallet::debit($request->user(), $data['amount'], 'cashout', 'Admin withdrawal');

        return back()->with('success', 'Withdrawal recorded.');
    }
}
