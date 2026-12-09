<?php

namespace App\Support;

use App\Models\User;
use App\Models\WalletRequest;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Adding money and cashing out need the admin's approval.
 *  - top-up: nothing moves until the admin approves, then the money is added.
 *  - cash-out: the money is taken out of the wallet right away (held), so it can't be spent twice.
 *    Approved = the admin sends it. Rejected = it goes back to the wallet.
 */
class WalletRequests
{
    public static function requestTopup(User $user, float $amount, string $method): WalletRequest
    {
        return WalletRequest::create(['user_id' => $user->id, 'kind' => 'topup', 'amount' => $amount, 'method' => $method]);
    }

    public static function requestCashout(User $user, float $amount, string $method, string $account): WalletRequest
    {
        return DB::transaction(function () use ($user, $amount, $method, $account) {
            $label = $method === 'gcash' ? 'GCash' : 'QR PH';
            Wallet::debit($user, $amount, 'cashout', "Cash out request via {$label} ({$account}), waiting for approval");

            return WalletRequest::create([
                'user_id' => $user->id, 'kind' => 'cashout', 'amount' => $amount, 'method' => $method, 'account' => $account,
            ]);
        });
    }

    public static function approve(WalletRequest $req, User $admin): void
    {
        DB::transaction(function () use ($req, $admin) {
            $req = WalletRequest::whereKey($req->id)->lockForUpdate()->firstOrFail();
            if ($req->status !== 'pending') {
                throw new RuntimeException('This request was already reviewed.');
            }

            if ($req->kind === 'topup') {
                Wallet::credit($req->user, $req->amount, 'topup', "Wallet top-up via {$req->method_label} (approved)");
            }
            // cash-out: the money was already taken out when it was requested

            $req->update(['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
        });
    }

    public static function reject(WalletRequest $req, User $admin): void
    {
        DB::transaction(function () use ($req, $admin) {
            $req = WalletRequest::whereKey($req->id)->lockForUpdate()->firstOrFail();
            if ($req->status !== 'pending') {
                throw new RuntimeException('This request was already reviewed.');
            }

            if ($req->kind === 'cashout') {
                Wallet::credit($req->user, $req->amount, 'refund', 'Cash out request was rejected: money returned');
            }

            $req->update(['status' => 'rejected', 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
        });
    }
}
