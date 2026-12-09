<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Support\WalletRequests;
use Illuminate\Http\Request;

/** The shop's wallet: sales land here. Cashing out needs the admin's approval. */
class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('shop.wallet', [
            'vendor' => $user->vendor,
            'balance' => (float) $user->wallet_balance,
            'sales' => (float) $user->walletTransactions()->where('type', 'sale')->sum('amount'),
            'pending' => $user->walletRequests()->where('status', 'pending')->latest()->get(),
            'transactions' => $user->walletTransactions()->with('order')->limit(50)->get(),
        ]);
    }

    public function cashout(Request $request)
    {
        $user = $request->user();
        $balance = (float) $user->wallet_balance;

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:50', 'max:' . $balance],
            'method' => ['required', 'in:qr_ph,gcash'],
            'account' => ['required', 'string', 'max:100'],
        ], [
            'amount.min' => 'The minimum cash out is ₱50.',
            'amount.max' => 'You can only cash out up to ' . \App\Support\Money::format($balance) . '.',
            'method.required' => 'Pick GCash or QR PH.',
            'account.required' => 'Enter your GCash number or account name.',
        ]);

        WalletRequests::requestCashout($user, (float) $data['amount'], $data['method'], trim($data['account']));

        return back()->with('success', 'Cash out request sent. The admin will approve it before the money is sent.');
    }
}
