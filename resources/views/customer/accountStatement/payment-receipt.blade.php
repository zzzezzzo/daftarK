<x-app-layout>
    @php
        $isWalletDeposit = $transaction->type === 'deposit';
        $isWalletPayment = $transaction->method === 'wallet' || $transaction->description === 'دفع من المحفظة';
    @endphp

    <div class="min-h-screen bg-zinc-200 py-6 px-3 dark:bg-zinc-950">
        <div class="max-w-[76mm] mx-auto w-full">
            <article id="payment-receipt" class="receipt-font bg-white text-black shadow-xl rounded-sm px-4 py-3 border border-zinc-200/80 text-right" dir="rtl">
                <header class="text-center border-b border-dashed border-black pb-2 mb-2">
                    <h1 class="text-xl font-extrabold m-0">محل ابو يزيد</h1>
                    <p class="text-xs font-semibold mt-0.5 mb-0">مشتول السوق</p>
                    <p class="text-xs font-bold tabular-nums m-0">01270042606</p>
                </header>

                <div class="text-center border-b border-dashed border-black pb-2 mb-2">
                    <h2 class="text-lg font-extrabold">
                        {{ $isWalletDeposit ? 'إيصال إيداع بالمحفظة' : 'إيصال استلام دفعة' }}
                    </h2>
                    <p class="text-xs">رقم الإيصال: {{ $isWalletDeposit ? 'DEP' : 'PAY' }}-{{ $transaction->id }}</p>
                </div>

                <section class="text-sm space-y-2 border-b border-dashed border-black pb-3 mb-3">
                    <div class="flex justify-between gap-2">
                        <span>التاريخ</span>
                        <strong>{{ optional($transaction->transaction_date)->format('Y-m-d H:i') ?: optional($transaction->created_at)->format('Y-m-d H:i') }}</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span>استلمنا من السيد</span>
                        <strong>{{ $customer->name }}</strong>
                    </div>
                    @if($customer->phone)
                        <div class="flex justify-between gap-2">
                            <span>رقم الهاتف</span>
                            <strong>{{ $customer->phone }}</strong>
                        </div>
                    @endif
                    <div class="flex justify-between gap-2">
                        <span>طريقة الدفع</span>
                        <strong>
                            {{ match($transaction->method) {
                                'bank' => 'تحويل بنكي',
                                'wallet' => 'رصيد المحفظة',
                                'cash' => 'نقدي',
                                default => $isWalletPayment ? 'رصيد المحفظة' : 'نقدي',
                            } }}
                        </strong>
                    </div>
                    @if($transaction->description)
                        <div>
                            <span>البيان:</span>
                            <strong>{{ $transaction->description }}</strong>
                        </div>
                    @endif
                </section>

                <section class="text-center border-b border-dashed border-black pb-3 mb-3">
                    <p class="text-sm font-bold">{{ $isWalletDeposit ? 'المبلغ المودع' : 'المبلغ المستلم' }}</p>
                    <p class="text-2xl font-black tabular-nums">{{ number_format($transaction->amount, 2) }} ج.م</p>
                </section>

                <footer class="text-center">
                    <p class="text-sm font-extrabold">شكراً لكم</p>
                    <p class="text-xs">توقيع المستلم: __________________</p>
                </footer>
            </article>

            <div class="flex gap-3 justify-center mt-5 print:hidden">
                <a href="{{ route('customerAccountStatement.transactionIndex', $customer->id) }}"
                   class="rounded-xl bg-zinc-700 px-5 py-3 text-sm font-semibold text-white">
                    رجوع للكشف
                </a>
                <button type="button" onclick="window.print()"
                        class="rounded-xl bg-gray-900 px-5 py-3 text-sm font-semibold text-white">
                    <i class="bi bi-printer-fill"></i> طباعة الإيصال
                </button>
            </div>
        </div>
    </div>

    <style>
        .receipt-font {
            font-family: Cairo, ui-sans-serif, system-ui, sans-serif !important;
        }

        @media print {
            @page { size: 76mm auto; margin: 0; }
            html, body { width: 76mm !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
            body * { visibility: hidden !important; }
            #payment-receipt, #payment-receipt * { visibility: visible !important; }
            #payment-receipt {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 76mm !important;
                max-width: 76mm !important;
                padding: 3mm !important;
                border: 0 !important;
                box-shadow: none !important;
                box-sizing: border-box !important;
            }
        }
    </style>
</x-app-layout>
