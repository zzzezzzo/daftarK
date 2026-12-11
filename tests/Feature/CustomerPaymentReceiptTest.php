<?php

use App\Http\Controllers\customer\accountStatementController;
use App\Http\Controllers\wallet\walletController;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\CustomerTransaction;
use App\Models\CustomerWallet;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('incoming customer payment displays a printable receipt', function () {
    $customer = Customer::create([
        'name' => 'Receipt customer',
        'phone' => '1234567890',
        'type' => 'walkin',
    ]);
    $transaction = CustomerTransaction::create([
        'customer_id' => $customer->id,
        'type' => 'payment',
        'amount' => 125.50,
        'description' => 'دفعة نقدية',
        'transaction_date' => '2026-04-20 10:30:00',
        'method' => 'cash',
    ]);

    Auth::login(User::factory()->create());
    $controller = app(accountStatementController::class);
    $listedTransactions = $controller->transactionIndex($customer->id, Request::create('/'))->getData()['transactions'];
    $listedTransaction = $listedTransactions->getCollection()->firstWhere('id', $transaction->id);
    $response = $controller->paymentReceipt($customer->id, $transaction->id);
    $html = $response->render();

    expect($response->name())->toBe('customer.accountStatement.payment-receipt')
        ->and($listedTransaction->can_print_receipt)->toBeTrue()
        ->and($html)->toContain('إيصال استلام دفعة')
        ->and($html)->toContain('125.50 ج.م');
});

test('wallet deposits and invoice wallet payments have printable receipts', function () {
    $customer = Customer::create([
        'name' => 'Receipt customer',
        'phone' => '1234567890',
        'type' => 'permanent',
    ]);
    $wallet = CustomerWallet::create([
        'customer_id' => $customer->id,
        'balance' => 0,
    ]);
    $invoice = CustomerInvoice::create([
        'invoice_number' => 'INV-1',
        'customer_id' => $customer->id,
        'date' => '2026-04-20',
        'total_amount' => 100,
        'paid_amount' => 50,
        'remining_amount' => 50,
        'state' => 'partial',
        'type' => 'payment',
    ]);
    app(walletController::class)->store(
        Request::create('/wallet/'.$customer->id, 'POST', ['balance' => 80]),
        $customer->id
    );
    $deposit = $customer->transactions()->where('type', 'deposit')->firstOrFail();
    $invoicePayment = $customer->transactions()->where('type', 'payment')->firstOrFail();

    Auth::login(User::factory()->create());
    $controller = app(accountStatementController::class);
    $listedTransactions = $controller->transactionIndex($customer->id, Request::create('/'))
        ->getData()['transactions']
        ->getCollection()
        ->keyBy('id');
    $depositReceipt = $controller->paymentReceipt($customer->id, $deposit->id)->render();
    $invoicePaymentReceipt = $controller->paymentReceipt($customer->id, $invoicePayment->id)->render();

    expect($listedTransactions[$deposit->id]->can_print_receipt)->toBeTrue()
        ->and($listedTransactions[$invoicePayment->id]->can_print_receipt)->toBeTrue()
        ->and($depositReceipt)->toContain('إيصال إيداع بالمحفظة')
        ->and($invoicePaymentReceipt)->toContain('رصيد المحفظة')
        ->and($invoicePayment->reference_id)->toBe($invoice->id)
        ->and($invoicePayment->method)->toBe('wallet');
});

test('receipt is unavailable for outgoing payments, refunds, and another customers transactions', function () {
    $customer = Customer::create([
        'name' => 'Receipt customer',
        'phone' => '1234567890',
        'type' => 'walkin',
    ]);
    $otherCustomer = Customer::create([
        'name' => 'Other customer',
        'phone' => '1234567891',
        'type' => 'walkin',
    ]);
    $controller = app(accountStatementController::class);
    $incomingPayment = CustomerTransaction::create([
        'customer_id' => $customer->id,
        'type' => 'payment',
        'amount' => 20,
        'description' => 'دفعة نقدية',
    ]);
    $outgoingPayment = CustomerTransaction::create([
        'customer_id' => $customer->id,
        'type' => 'payment',
        'amount' => 10,
        'description' => 'سحب من المحفظة',
        'reference_type' => 'treasury_payment',
    ]);
    $returnInvoice = CustomerInvoice::create([
        'invoice_number' => 'RET-1',
        'customer_id' => $customer->id,
        'date' => '2026-04-20',
        'total_amount' => 10,
        'paid_amount' => 10,
        'remining_amount' => 0,
        'state' => 'paid',
        'type' => 'return',
    ]);
    $refundPayment = CustomerTransaction::create([
        'customer_id' => $customer->id,
        'type' => 'payment',
        'amount' => 10,
        'description' => 'إرجاع نقدي',
        'reference_id' => $returnInvoice->id,
        'reference_type' => 'invoice',
    ]);
    $listedTransactions = $controller->transactionIndex($customer->id, Request::create('/'))
        ->getData()['transactions']
        ->getCollection()
        ->keyBy('id');

    expect(fn () => $controller->paymentReceipt($customer->id, $outgoingPayment->id))
        ->toThrow(NotFoundHttpException::class)
        ->and(fn () => $controller->paymentReceipt($customer->id, $refundPayment->id))
        ->toThrow(NotFoundHttpException::class)
        ->and(fn () => $controller->paymentReceipt($otherCustomer->id, $incomingPayment->id))
        ->toThrow(ModelNotFoundException::class)
        ->and($listedTransactions[$outgoingPayment->id]->can_print_receipt)->toBeFalse()
        ->and($listedTransactions[$refundPayment->id]->can_print_receipt)->toBeFalse();
});
