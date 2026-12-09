<?php

namespace App\Http\Controllers;

use App\Support\WalletRequests;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public const TOPUP_PRESETS = [50, 100, 200, 500, 1000];
    public const TOPUP_MIN = 20;
    public const TOPUP_MAX = 5000;
    public const CASHOUT_MIN = 50;

    public function index(Request $request)
    {
        $user = $request->user();
        $balance = (float) $user->wallet_balance;
        $committed = $user->isRunner() ? (float) $user->walletCommitted() : 0;

        return view('wallet', [
            'balance' => $balance,
            'transactions' => $user->walletTransactions()->with('order')->limit(50)->get(),
            'presets' => self::TOPUP_PRESETS,
            'committed' => $committed,
            'withdrawable' => max(0, round($balance - $committed, 2)),
            'pending' => $user->walletRequests()->where('status', 'pending')->latest()->get(),
        ]);
    }

    /** Asks the admin to add money. Nothing is added until the admin approves. */
    public function topup(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:' . self::TOPUP_MIN, 'max:' . self::TOPUP_MAX],
            'payment_method' => ['required', 'in:qr_ph,gcash'],
        ], [
            'amount.required' => 'Enter how much you want to add.',
            'amount.min' => 'The minimum top-up is ₱' . self::TOPUP_MIN . '.',
            'amount.max' => 'The maximum top-up at once is ₱' . number_format(self::TOPUP_MAX) . '.',
            'payment_method.required' => 'Pick what kind of payment method.',
            'payment_method.in' => 'Pick what kind of payment method.',
        ]);

        $amount = round((float) $data['amount'], 2);
        $methodLabel = $data['payment_method'] === 'gcash' ? 'GCash' : 'QR PH';

        WalletRequests::requestTopup($request->user(), $amount, $data['payment_method']);

        return back()->with('success', 'Top-up request of ' . \App\Support\Money::format($amount) . " ({$methodLabel}) sent. The money is added once the admin approves it.");
    }

    /** Asks the admin to send money out. The amount is held right away and returned if the admin rejects it. */
    public function cashout(Request $request)
    {
        $user = $request->user();
        $balance = (float) $user->wallet_balance;
        $committed = $user->isRunner() ? (float) $user->walletCommitted() : 0;
        $maxCashout = max(0, round($balance - $committed, 2));

        $data = $request->validate([
            'cashout_amount' => ['required', 'numeric', 'min:' . self::CASHOUT_MIN, 'max:' . $maxCashout],
            'cashout_method' => ['required', 'in:qr_ph,gcash'],
            'account_details' => ['required', 'string', 'max:100'],
        ], [
            'cashout_amount.required' => 'Enter how much you want to cash out.',
            'cashout_amount.min' => 'The minimum cash out is ₱' . self::CASHOUT_MIN . '.',
            'cashout_amount.max' => 'You can only cash out up to ' . \App\Support\Money::format($maxCashout) . '.',
            'cashout_method.required' => 'Pick what kind of payment method.',
            'cashout_method.in' => 'Pick what kind of payment method.',
            'account_details.required' => 'Enter your GCash number or account name.',
        ]);

        $amount = round((float) $data['cashout_amount'], 2);
        $methodLabel = $data['cashout_method'] === 'gcash' ? 'GCash' : 'QR PH';
        $account = trim($data['account_details']);

        WalletRequests::requestCashout($user, $amount, $data['cashout_method'], $account);

        return back()->with('success', 'Cash out request of ' . \App\Support\Money::format($amount) . " to your {$methodLabel} ({$account}) sent. The admin will approve it before the money is sent.");
    }
}