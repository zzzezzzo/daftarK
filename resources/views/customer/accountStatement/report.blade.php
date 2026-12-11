@php
    $fromDate = request('from_date');
    $toDate = request('to_date');
@endphp

<x-app-layout>
    <div id="statement-print-area" class="page-shell print:bg-white print:p-0">
        <div class="page-container print:max-w-none print:px-0">
            <div class="ui-card overflow-hidden mb-5 print:hidden">
                <div class="p-5">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h1 class="text-xl font-bold text-slate-800 dark:text-white">تقرير الحساب المالي</h1>
                            <p class="text-sm text-slate-500">{{ $customer->name }}</p>
                        </div>
                        <a href="{{ route('customerAccountStatement.index', $customer->id) }}" class="ui-btn">
                            <i class="bi bi-arrow-right"></i> رجوع لكشف الحساب
                        </a>
                    </div>

                    <form method="GET" action="{{ route('customerAccountStatement.report', $customer->id) }}"
                          class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-3 items-end">
                        <input type="hidden" name="report_submitted" value="1">
                        <div class="xl:col-span-3">
                            <label class="block text-xs text-slate-500 mb-1">من تاريخ</label>
                            <input type="date" name="from_date" value="{{ $fromDate }}" class="ui-input">
                        </div>
                        <div class="xl:col-span-3">
                            <label class="block text-xs text-slate-500 mb-1">إلى تاريخ</label>
                            <input type="date" name="to_date" value="{{ $toDate }}" class="ui-input">
                        </div>
                        <div class="xl:col-span-3 grid grid-cols-2 gap-2">
                            <label class="ui-input flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="include_summary" value="1"
                                       {{ $includeSummary ? 'checked' : '' }} class="rounded">
                                عرض الملخص
                            </label>
                            <label class="ui-input flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="include_items" value="1"
                                       {{ $includeItems ? 'checked' : '' }} class="rounded">
                                عرض الأصناف
                            </label>
                        </div>
                        <div class="xl:col-span-3 flex gap-2">
                            <button type="submit" class="ui-btn-primary flex-1">
                                <i class="bi bi-funnel"></i> عرض التقرير
                            </button>
                            @if($reportSubmitted)
                                <button type="button" onclick="window.print()" class="ui-btn-success flex-1">
                                    <i class="bi bi-printer"></i> طباعة
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if($reportSubmitted)
            <article class="statement-receipt bg-white text-slate-900 rounded-2xl border border-slate-200 shadow-sm p-6 print:rounded-none print:border-0 print:shadow-none print:p-2"
                     dir="rtl">
                <header class="text-center border-b-2 border-slate-800 pb-4 mb-5">
                    <h1 class="text-2xl font-bold">محل ابو يزيد</h1>
                    <p class="text-sm">كشف حساب تحليلي - رصيد بعد كل عملية</p>
                    @if($fromDate || $toDate)
                        <p class="text-sm mt-1">
                            الفترة: {{ $fromDate ?: 'البداية' }} إلى {{ $toDate ?: 'حتى الآن' }}
                        </p>
                    @else
                        <p class="text-sm mt-1">كشف كامل - جميع الفترات</p>
                    @endif
                </header>

                <section class="statement-customer-info grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5 text-sm">
                    <div><span class="text-slate-500">رقم العميل:</span> <strong>{{ $customer->id }}</strong></div>
                    <div><span class="text-slate-500">اسم العميل:</span> <strong>{{ $customer->name }}</strong></div>
                    @if($customer->phone)
                        <div><span class="text-slate-500">رقم الهاتف:</span> <strong>{{ $customer->phone }}</strong></div>
                    @endif
                    <div><span class="text-slate-500">العملة:</span> <strong>جنيه مصري (ج.م)</strong></div>
                    <div><span class="text-slate-500">تاريخ التقرير:</span> <strong>{{ now()->format('Y-m-d') }}</strong></div>
                </section>

                <p class="mb-2 text-xs text-slate-600 print:hidden">
                    المدين يزيد الرصيد المستحق على العميل، والدائن يقلله. الحركات مرتبة حسب تاريخها.
                </p>
                <section class="overflow-x-auto">
                    <table class="statement-invoices-table w-full border-collapse border border-slate-400 text-sm">
                        <thead>
                            <tr class="bg-slate-100">
                                <th class="border border-slate-400 p-2">التاريخ</th>
                                <th class="border border-slate-400 p-2">نوع المستند</th>
                                <th class="border border-slate-400 p-2">رقم المستند</th>
                                <th class="border border-slate-400 p-2">البيان / المرجع</th>
                                <th class="border border-slate-400 p-2">مدين</th>
                                <th class="border border-slate-400 p-2">دائن</th>
                                <th class="border border-slate-400 p-2">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="statement-invoice-row statement-opening-row">
                                <td data-label="التاريخ" class="border border-slate-400 p-2">{{ $fromDate ?: '—' }}</td>
                                <td data-label="نوع المستند" class="border border-slate-400 p-2">—</td>
                                <td data-label="رقم المستند" class="border border-slate-400 p-2">—</td>
                                <td data-label="البيان" class="border border-slate-400 p-2 font-bold">الرصيد الافتتاحي</td>
                                <td data-label="مدين" class="border border-slate-400 p-2">—</td>
                                <td data-label="دائن" class="border border-slate-400 p-2">—</td>
                                <td data-label="الرصيد" class="border border-slate-400 p-2 tabular-nums">{{ number_format($openingBalance, 2) }}</td>
                            </tr>
                            @forelse($ledgerMovements as $movement)
                                <tr class="statement-invoice-row">
                                    <td data-label="التاريخ" class="border border-slate-400 p-2">{{ $movement['date']->format('Y-m-d') }}</td>
                                    <td data-label="نوع المستند" class="border border-slate-400 p-2">{{ $movement['document_type'] }}</td>
                                    <td data-label="رقم المستند" class="border border-slate-400 p-2 font-bold">{{ $movement['document_number'] }}</td>
                                    <td data-label="البيان" class="border border-slate-400 p-2 font-bold">
                                        {{ $movement['description'] }}
                                        @if($movement['reference'])
                                            <span>{{ $movement['reference'] }}</span>
                                        @endif
                                    </td>
                                    <td data-label="مدين" class="border border-slate-400 p-2 tabular-nums">
                                        {{ $movement['debit'] > 0 ? number_format($movement['debit'], 2) : '—' }}
                                    </td>
                                    <td data-label="دائن" class="border border-slate-400 p-2 tabular-nums">
                                        {{ $movement['credit'] > 0 ? number_format($movement['credit'], 2) : '—' }}
                                    </td>
                                    <td data-label="الرصيد" class="border border-slate-400 p-2 tabular-nums">
                                        {{ number_format($movement['balance'], 2) }}
                                    </td>
                                </tr>
                                @if($includeItems && $movement['invoice'] && $movement['invoice']->items->isNotEmpty())
                                    <tr class="statement-items-row">
                                        <td colspan="7" class="border border-slate-400 p-2 bg-slate-50">
                                            <div class="grid grid-cols-1 gap-1">
                                                @foreach($movement['invoice']->items as $item)
                                                    <div class="flex justify-between gap-3">
                                                        <span>{{ $item->product->name ?? 'صنف محذوف' }}</span>
                                                        <span class="tabular-nums">
                                                            {{ $item->quantity }} × {{ number_format($item->unit_price, 2) }}
                                                            = {{ number_format($item->quantity * $item->unit_price, 2) }} ج.م
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr class="statement-empty-row">
                                    <td colspan="7" class="border border-slate-400 p-6 text-center text-slate-500">
                                        لا توجد حركات تطابق خيارات التقرير
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>

                @if($includeSummary)
                    <section class="statement-summary grid grid-cols-2 gap-3 mt-4 pt-3 border-t border-slate-300 text-sm">
                        <div><strong>عدد العمليات:</strong> {{ $operationCount }}</div>
                        <div><strong>إجمالي المدين:</strong> {{ number_format($debitTotal, 2) }}</div>
                        <div><strong>إجمالي الدائن:</strong> {{ number_format($creditTotal, 2) }}</div>
                        <div><strong>الرصيد الافتتاحي:</strong> {{ number_format($openingBalance, 2) }}</div>
                        @if($includeItems)
                            <div><strong>إجمالي الأصناف:</strong> {{ number_format($quantityTotal, 2) }}</div>
                        @endif
                        <div class="col-span-2 text-lg font-bold border-t border-slate-400 pt-2">
                            الرصيد الختامي: {{ number_format($endingBalance, 2) }} ج.م
                        </div>
                    </section>
                @endif

                <footer class="mt-4 pt-2 border-t border-slate-300 text-center text-xs">
                    @if($includeSummary)
                        <span>تم استخراج التقرير في {{ now()->format('Y-m-d H:i') }}</span>
                    @else
                        <span>نهاية التقرير</span>
                    @endif
                </footer>
            </article>
            @else
                <div class="ui-card p-8 text-center text-slate-500">
                    <i class="bi bi-sliders text-3xl mb-3 block"></i>
                    <p class="font-semibold">حدد خيارات التقرير أولاً</p>
                    <p class="text-sm mt-1">اختر الفترة والمعلومات التي تريد ظهورها، ثم اضغط «عرض التقرير».</p>
                </div>
            @endif
        </div>
    </div>

    <style>
        @media print {
            @page { size: 76mm auto; margin: 0; }
            html, body { width: 76mm !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
            #statement-print-area,
            #statement-print-area * {
                visibility: visible !important;
                max-height: none !important;
                overflow: visible !important;
            }
            #statement-print-area {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 76mm !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #statement-print-area .page-container,
            #statement-print-area .statement-receipt {
                width: 76mm !important;
                max-width: 76mm !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 3mm !important;
                box-sizing: border-box !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                color: #000 !important;
                font-family: Cairo, sans-serif !important;
                font-size: 9pt !important;
            }
            nav, aside, #sidebar, #sidebarToggle, #sidebarOverlay { display: none !important; }
            main, main > div, main > div > div { min-height: 0 !important; }
            .statement-customer-info { display: block !important; }
            .statement-customer-info > div { margin-bottom: 1mm !important; }
            .statement-summary { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 1mm !important; }
            .statement-summary > div { padding: 1.5mm !important; border-radius: 0 !important; }
            .statement-invoices-table { display: block !important; width: 100% !important; border: 0 !important; }
            .statement-invoices-table thead { display: none !important; }
            .statement-invoices-table tbody { display: block !important; }
            .statement-invoice-row {
                display: grid !important;
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                border-bottom: 1px dashed #555 !important;
                page-break-inside: avoid !important;
            }
            .statement-invoice-row td {
                display: block !important;
                min-width: 0 !important;
                padding: 1.5mm !important;
                border: 0 !important;
                font-size: 8pt !important;
                overflow-wrap: anywhere !important;
            }
            .statement-invoice-row td::before {
                content: attr(data-label) ": " !important;
                font-weight: 700 !important;
            }
            .statement-items-row { display: block !important; page-break-inside: avoid !important; }
            .statement-items-row td { display: block !important; padding: 1.5mm !important; border: 0 !important; }
            .statement-items-row td > div > div { border-bottom: 1px dotted #999; padding: 1mm 0; }
            .statement-empty-row { display: block !important; }
            .statement-empty-row td { display: block !important; }
            .statement-receipt > footer { display: block !important; }
            .statement-receipt > footer > * { display: block !important; margin-top: 1mm !important; }
            tr { page-break-inside: avoid !important; }
            table { page-break-inside: auto !important; }
        }
    </style>
</x-app-layout>
