<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Balance;
use App\Services\CryptoBalanceService;
use App\Enums\TransactionType;
use App\Enums\TransactionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Exception;

class CryptoBalanceTest extends TestCase
{
    use RefreshDatabase;

    private CryptoBalanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(CryptoBalanceService::class);
    }

    /** @test */
    public function deposit_increases_balance_and_creates_transaction(): void
    {
        $user = User::factory()->create();
        $currency = 'BTC';
        $amount = 1.5;

        $tx = $this->service->deposit($user->id, $currency, $amount);

        $balance = Balance::where('user_id', $user->id)->where('currency', $currency)->first();

        $this->assertNotNull($balance);
        $this->assertEquals($amount, $balance->balance);
        $this->assertEquals($amount, $tx->amount);
        $this->assertEquals(TransactionType::Deposit, $tx->type);
        $this->assertEquals(TransactionStatus::Confirmed, $tx->status);
    }

    /** @test */
    public function withdraw_decreases_balance_and_creates_pending_transaction(): void
    {
        $user = User::factory()->create();
        $currency = 'BTC';
        $initialAmount = 2.0;

        $this->service->deposit($user->id, $currency, $initialAmount);

        $withdrawAmount = 1.0;
        $tx = $this->service->withdraw($user->id, $currency, $withdrawAmount);

        $balance = Balance::where('user_id', $user->id)->where('currency', $currency)->first();

        $this->assertEquals($initialAmount - $withdrawAmount, $balance->balance);
        $this->assertEquals($withdrawAmount, $tx->amount);
        $this->assertEquals(TransactionType::Withdraw, $tx->type);
        $this->assertEquals(TransactionStatus::Pending, $tx->status);
    }

    /** @test */
    public function cannot_withdraw_more_than_balance(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Insufficient balance');

        $user = User::factory()->create();
        $currency = 'BTC';

        // баланс ещё не существует → сервис сам проверит и выбросит исключение
        $this->service->withdraw($user->id, $currency, 1.0);
    }

    /** @test */
    public function deposit_is_idempotent_when_using_tx_hash(): void
    {
        $user = User::factory()->create();
        $currency = 'BTC';
        $amount = 1.0;
        $txHash = 'uniquehash123';

        $this->service->deposit($user->id, $currency, $amount, $txHash);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Transaction already processed');

        $this->service->deposit($user->id, $currency, $amount, $txHash);
    }

    /** @test */
    public function confirm_transaction_changes_status_to_confirmed(): void
    {
        $user = User::factory()->create();
        $currency = 'BTC';
        $amount = 1.0;
        $txHash = 'hash_to_confirm';

        $tx = $this->service->deposit($user->id, $currency, $amount, $txHash);

        // имитируем pending статус
        $tx->status = TransactionStatus::Pending;
        $tx->save();

        $confirmedTx = $this->service->confirmTransaction($txHash);

        $this->assertEquals(TransactionStatus::Confirmed, $confirmedTx->status);
    }
}
