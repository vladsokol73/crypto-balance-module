<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Balance;
use App\Models\Transaction;
use App\Enums\TransactionType;
use App\Enums\TransactionStatus;
use Illuminate\Support\Facades\DB;
use Exception;

class CryptoBalanceService
{
    public function deposit(int $userId, string $currency, float $amount, ?string $txHash = null): Transaction
    {
        return DB::transaction(function () use ($userId, $currency, $amount, $txHash) {

            // идемпотентность по tx_hash
            if ($txHash && Transaction::where('tx_hash', $txHash)->exists()) {
                throw new Exception('Transaction already processed');
            }

            // ищем баланс, если нет — создаём с нулем
            $balance = Balance::firstOrCreate(
                ['user_id' => $userId, 'currency' => $currency],
                ['balance' => 0]
            );

            $balance->balance = bcadd((string)$balance->balance, (string)$amount, 8);
            $balance->save();

            return Transaction::create([
                'user_id' => $userId,
                'currency' => $currency,
                'amount' => $amount,
                'type' => TransactionType::Deposit,
                'status' => TransactionStatus::Confirmed,
                'tx_hash' => $txHash,
            ]);
        });
    }

    public function withdraw(int $userId, string $currency, float $amount): Transaction
    {
        return DB::transaction(function () use ($userId, $currency, $amount) {

            $balance = Balance::where('user_id', $userId)
                ->where('currency', $currency)
                ->lockForUpdate()
                ->first();

            if (!$balance || bccomp((string)$balance->balance, (string)$amount, 8) < 0) {
                throw new Exception('Insufficient balance');
            }

            $balance->balance = bcsub((string)$balance->balance, (string)$amount, 8);
            $balance->save();

            return Transaction::create([
                'user_id' => $userId,
                'currency' => $currency,
                'amount' => $amount,
                'type' => TransactionType::Withdraw,
                'status' => TransactionStatus::Pending,
                'tx_hash' => null,
            ]);
        });
    }

    public function confirmTransaction(string $txHash): Transaction
    {
        $tx = Transaction::where('tx_hash', $txHash)->firstOrFail();
        $tx->status = TransactionStatus::Confirmed;
        $tx->save();

        return $tx;
    }
}
