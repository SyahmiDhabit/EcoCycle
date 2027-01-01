<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Invoice;
use App\Models\MaterialExchange;
use App\Models\Payment;
use App\Models\User;
use App\Services\AdminReportPdfGenerator;
use App\Services\AdminReportService;
use App\Services\InvoicePdfGenerator;
use App\Services\MalaysiaTimeFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(Request $request, AdminReportService $reports): View
    {
        return view('admin.reports.index', $this->reportData($request, $reports));
    }

    public function receipt(Invoice $invoice, InvoicePdfGenerator $pdf): Response
    {
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '', $invoice->invoice_number);

        return response($pdf->generate($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function pdf(Request $request, AdminReportService $reports, AdminReportPdfGenerator $pdf): Response
    {
        $data = $this->reportData($request, $reports);
        $orders = $reports->ordersForExport($data['filters'], $data['start'], $data['end'])->lazy(250);
        $filename = 'EcoCycle-Admin-Report-'.$data['start']->format('Y-m-d').'-'.$data['end']->format('Y-m-d').'.pdf';

        return response($pdf->generate($data, $orders), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @return array<string, mixed> */
    private function reportData(Request $request, AdminReportService $reports): array
    {
        $validator = Validator::make($request->query(), [
            'period' => ['nullable', Rule::in(['day', 'week', 'month', 'quarter', 'year', 'custom'])],
            'from' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'to' => ['exclude_unless:period,custom', 'required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:9998-12-31'],
            'business_id' => ['nullable', 'integer', Rule::exists('business', 'id')],
            'order_status' => ['nullable', Rule::in(array_keys(MaterialExchange::DELIVERY_STATUS_LABELS))],
            'payment_status' => ['nullable', Rule::in(Payment::ALLOWED_STATUSES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $validator->after(function ($validator) use ($request): void {
            if ($request->query('period') !== 'custom' || $validator->errors()->isNotEmpty()) {
                return;
            }

            $from = CarbonImmutable::parse($request->query('from'), MalaysiaTimeFormatter::TIMEZONE);
            $to = CarbonImmutable::parse($request->query('to'), MalaysiaTimeFormatter::TIMEZONE);
            if ($from->diffInDays($to) > 3660) {
                $validator->errors()->add('to', 'Choose a date range of at most 10 years.');
            }
        });

        $invalid = $validator->fails();
        $filters = $invalid ? [] : $validator->validated();
        $filters['period'] = $filters['period'] ?? 'month';
        [$start, $end] = $reports->dateRange($filters);

        return [
            ...$reports->build($filters, $start, $end),
            'filters' => $filters,
            'start' => $start,
            'end' => $end,
            'filterErrors' => $validator->errors(),
            'businessOptions' => User::query()->orderBy('business_name')->orderBy('id')->get(['id', 'business_name', 'name']),
            'orderStatuses' => MaterialExchange::DELIVERY_STATUS_LABELS,
            'paymentStatuses' => Payment::ALLOWED_STATUSES,
            'notifications' => AdminNotification::query()->latest()->take(10)->get(),
            'unreadNotificationsCount' => AdminNotification::query()->where('is_read', false)->count(),
        ];
    }
}
