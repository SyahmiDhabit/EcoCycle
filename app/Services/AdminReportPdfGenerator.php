<?php

namespace App\Services;

use App\Models\MaterialExchange;

/** A paginated, read-only report using the existing Business Receipt visual identity. */
final class AdminReportPdfGenerator
{
    private const WIDTH = 841.89;

    private const HEIGHT = 595.28;

    private const MARGIN = 40.0;

    private const BODY_SIZE = 9.4;

    private const LINE_HEIGHT = 12.0;

    private const INK = [0.059, 0.090, 0.165];

    private const GREEN = [0.078, 0.220, 0.145];

    private const MUTED = [0.278, 0.333, 0.412];

    /** @var list<string> */
    private array $pages = [];

    /** @var list<float> */
    private array $pageHeights = [];

    private float $pageHeight = self::HEIGHT;

    private string $page = '';

    private float $y = 0;

    private string $sectionTitle = '';

    /**
     * @param  array<string, mixed>  $report
     * @param  iterable<MaterialExchange>  $orders
     */
    public function generate(array $report, iterable $orders): string
    {
        $this->pages = [];
        $this->pageHeights = [];
        $this->page = '';
        $this->newPage();
        $filters = $report['filters'];
        $company = empty($filters['business_id']) ? null : $report['businessOptions']->firstWhere('id', (int) $filters['business_id']);
        $metrics = $report['metrics'];
        $this->contextPanels(
            'Period: '.MalaysiaTimeFormatter::date($report['start']).' - '.MalaysiaTimeFormatter::date($report['end'])."\nTime zone: Asia/Kuala_Lumpur",
            'Company: '.($company?->business_name ?: $company?->name ?: 'All companies')
                ."\nOrder status: ".(isset($filters['order_status']) ? MaterialExchange::formatDeliveryStatus($filters['order_status']) : 'All statuses')
                .' | Payment status: '.(isset($filters['payment_status']) ? AdminReportDisplay::paymentFilterLabel($filters['payment_status']) : 'All statuses'),
        );
        if ($report['filterErrors']->isNotEmpty()) {
            $this->paragraph('Invalid filters: showing this month for all companies. '.implode(' ', $report['filterErrors']->all()));
        }
        if (config('demo.enabled')) {
            $this->demoNotice();
        }

        $this->overview($metrics);
        if ($metrics['missingPayments'] > 0) {
            $this->paragraph($metrics['missingPayments'].' paid-labelled orders have incomplete payment data and are excluded from paid totals.');
        }

        $this->section('Orders report - all '.number_format($metrics['orders']).' matching records');
        $this->paragraph('Includes every matching order, regardless of the page selected on screen. Quantities and currencies are not combined.');
        $rows = (function () use ($orders): \Generator {
            foreach ($orders as $order) {
                yield [
                    $order->resolvedOrderReference()."\n".MalaysiaTimeFormatter::dateTime($order->created_at),
                    ($order->item_name ?: $order->item?->name ?: 'Unavailable material').' ['.$order->listingTypeLabel().']',
                    'Seller: '.($order->seller_business_name ?: $order->provider?->business_name ?: 'Unavailable seller')
                        ."\nBuyer: ".($order->buyer_business_name ?: $order->requester?->business_name ?: 'Unavailable buyer'),
                    $order->quantity.' '.$order->unit,
                    AdminReportDisplay::orderTotal($order),
                    $order->deliveryStatusLabel(),
                    $order->paymentStatusLabel()."\n".MalaysiaTimeFormatter::dateTime($order->payment?->paid_at),
                ];
            }
        })();
        $this->table(['Order / created', 'Material', 'Seller / buyer', 'Quantity', 'Order total', 'Order status', 'Payment'],
            [132, 142, 166, 54, 80, 85, 102.89], $rows);
        $this->pages[] = $this->page;
        $this->pageHeights[] = $this->pageHeight;

        return $this->assemble();
    }

    private function newPage(float $height = self::HEIGHT): void
    {
        if ($this->page !== '') {
            $this->pages[] = $this->page;
            $this->pageHeights[] = $this->pageHeight;
        }
        $this->pageHeight = $height;
        $this->page = '';
        if ($this->pages !== []) {
            $this->box(self::MARGIN, $height - 64, self::WIDTH - 2 * self::MARGIN, 32, self::GREEN);
            $this->text(self::MARGIN + 14, $height - 53, 'EcoCycle Admin Report', 12.5, true, [1, 1, 1]);
            $this->y = $height - 70;

            return;
        }
        $this->box(self::MARGIN, $height - 96, self::WIDTH - 2 * self::MARGIN, 64, self::GREEN);
        $this->box(self::MARGIN + 14, $height - 82, 36, 36, [1, 1, 1]);
        $this->page .= sprintf("q 1.15 0 0 -1.15 %.2F %.2F cm 0.086 0.396 0.204 RG 1.7 w 1 J\n", self::MARGIN + 19.4, $height - 51.4)
            ."1.916 20.125 m 1.916 18.081 2.812 16.348 4.442 15.295 c\n"
            ."4.442 15.295 m 5.105 14.867 5.889 14.552 6.785 14.375 c 9.104 13.915 11.5 12.458 12.458 11.5 c\n"
            ."4.442 15.295 m 4.812 16.088 5.336 16.808 5.993 17.408 c 7.235 18.544 8.858 19.172 10.541 19.167 c\n"
            ."15.544 19.167 20.125 14.854 20.125 9.583 c 20.125 5.922 19.167 3.833 18.208 1.916 c\n"
            ."16.292 4.293 14.854 4.791 9.391 5.845 c 7.732 6.129 6.24 7.025 5.212 8.357 c\n"
            ."4.183 9.689 3.692 11.358 3.837 13.035 c 3.905 13.825 4.112 14.589 4.442 15.295 c h S Q\n";
        $this->text(self::MARGIN + 64, $height - 59, 'EcoCycle Admin Report', 18, true, [1, 1, 1]);
        $this->text(self::MARGIN + 64, $height - 77, 'EcoCycle Malaysia - Business activity, material exchanges and waste records', 9.3, false, [0.82, 0.90, 0.84]);
        $this->y = $height - 112;
    }

    private function contextPanels(string $period, string $filters): void
    {
        $width = (self::WIDTH - 2 * self::MARGIN - 12) / 2;
        $values = [$period, $filters];
        $wrapped = array_map(fn (string $value): array => $this->wrap($value, $width - 24), $values);
        $height = 32 + max(array_map(count(...), $wrapped)) * self::LINE_HEIGHT;
        foreach (['REPORT PERIOD', 'SELECTED FILTERS'] as $index => $label) {
            $x = self::MARGIN + $index * ($width + 12);
            $this->box($x, $this->y - $height, $width, $height, $index === 0 ? [0.980, 0.988, 0.980] : [1, 1, 1]);
            $this->text($x + 12, $this->y - 16, $label, 8.5, true, self::GREEN);
            foreach ($wrapped[$index] as $lineIndex => $line) {
                $this->text($x + 12, $this->y - 32 - $lineIndex * self::LINE_HEIGHT, $line, self::BODY_SIZE);
            }
        }
        $this->y -= $height + 8;
    }

    private function demoNotice(): void
    {
        $notice = 'LOCAL DEMO: All payments and receipts are simulated. No Stripe charges or external emails.';
        $this->box(self::MARGIN, $this->y - 23, self::WIDTH - 2 * self::MARGIN, 23, [0.98, 0.95, 0.84]);
        $this->text(self::MARGIN + 12, $this->y - 15, $notice, 9.2, true, [0.45, 0.32, 0.10]);
        $this->y -= 29;
    }

    /** @param array<string, mixed> $metrics */
    private function overview(array $metrics): void
    {
        $this->section('Overview');
        $width = (self::WIDTH - 2 * self::MARGIN - 24) / 3;
        $cards = ['New companies' => $metrics['businesses'], 'Orders created' => $metrics['orders'],
            'Paid transactions' => $metrics['paidTransactions']];
        foreach (array_values(array_keys($cards)) as $index => $label) {
            $x = self::MARGIN + $index * ($width + 12);
            $this->box($x, $this->y - 60, $width, 60, [0.980, 0.988, 0.980]);
            $this->text($x + 14, $this->y - 18, strtoupper($label), 9.0, true, self::MUTED);
            $value = number_format($cards[$label]);
            $size = 25.0;
            while ($this->textWidth($value, $size, true) > $width - 28 && $size > 18) {
                $size--;
            }
            $this->text($x + 14, $this->y - 46, $value, $size, true, self::GREEN);
        }
        $this->y -= 68;
        $fullWidth = self::WIDTH - 2 * self::MARGIN;
        $money = [];
        foreach ($metrics['paidByCurrency'] as $currency => $amount) {
            $money[] = AdminReportDisplay::currencyLabel($currency).' '.number_format($amount / 100, 2);
        }
        $moneyLines = $this->wrap($money === [] ? 'RM 0.00 - no paid transactions' : implode('   |   ', $money), $fullWidth - 28, 17, true);
        $height = max(49, 28 + count($moneyLines) * 20);
        $this->box(self::MARGIN, $this->y - $height, $fullWidth, $height, [0.929, 0.969, 0.933]);
        $this->text(self::MARGIN + 14, $this->y - 16, 'PAID TRADING VALUE', 8.8, true, self::GREEN);
        foreach ($moneyLines as $index => $line) {
            $this->text(self::MARGIN + 14, $this->y - 39 - $index * 20, $line, 17, true, self::GREEN);
        }
        $this->y -= $height + 14;
        $this->paragraph('Financial totals use recorded payment dates and stay separate by currency. Order totals are not additional paid revenue.');
    }

    private function section(string $title): void
    {
        if ($this->y < 100) {
            $this->newPage();
        }
        $this->sectionTitle = $title;
        $this->y -= 8;
        $this->text(self::MARGIN, $this->y, $title, 12.5, true, self::GREEN);
        $this->y -= 16;
    }

    private function paragraph(string $text): void
    {
        foreach ($this->wrap($text, self::WIDTH - 2 * self::MARGIN, 9.2) as $line) {
            if ($this->y < 52) {
                $this->newPage();
            }
            $this->text(self::MARGIN, $this->y, $line, 9.2, false, self::MUTED);
            $this->y -= 13;
        }
        $this->y -= 4;
    }

    /** @param list<string> $headers @param list<float|int> $widths @param iterable<list<string>> $rows */
    private function table(array $headers, array $widths, iterable $rows): void
    {
        $title = $this->sectionTitle;
        $header = function () use ($headers, $widths): void {
            $x = self::MARGIN;
            foreach ($headers as $index => $label) {
                $this->box($x, $this->y - 26, $widths[$index], 26, [0.980, 0.988, 0.980]);
                $this->text($x + 8, $this->y - 17, $label, 9.2, true, self::MUTED);
                $x += $widths[$index];
            }
            $this->y -= 26;
        };
        $continue = function (float $height = self::HEIGHT) use ($title, $header): void {
            $this->newPage($height);
            $this->section($title.' (continued)');
            $header();
        };
        $headerDrawn = false;
        $count = 0;
        foreach ($rows as $row) {
            $lines = [];
            foreach ($row as $index => $value) {
                $lines[] = $this->wrap($value, $widths[$index] - 16);
            }
            $length = max(array_map(count(...), $lines));
            $height = $length * self::LINE_HEIGHT + 12;
            if ($this->y - $height - ($headerDrawn ? 0 : 26) < 42) {
                $continue(max(self::HEIGHT, $height + 216));
                $headerDrawn = true;
            } elseif (! $headerDrawn) {
                $header();
                $headerDrawn = true;
            }
            $x = self::MARGIN;
            foreach ($lines as $index => $cell) {
                $statusCell = in_array($headers[$index], ['Order status', 'Payment', 'Status'], true);
                $tone = $this->statusTone(explode("\n", $row[$index])[0]);
                $fill = $statusCell ? $tone['background'] : ($count % 2 === 0 ? [1, 1, 1] : [0.980, 0.988, 0.980]);
                $this->box($x, $this->y - $height, $widths[$index], $height, $fill);
                foreach ($cell as $lineIndex => $line) {
                    $color = $statusCell ? $tone['ink'] : self::INK;
                    $this->text($x + 8, $this->y - 16 - $lineIndex * self::LINE_HEIGHT, $line, self::BODY_SIZE, $statusCell && $lineIndex === 0, $color);
                }
                $x += $widths[$index];
            }
            $this->y -= $height;
            $count++;
        }
        if ($count === 0) {
            if ($this->y < 100) {
                $this->newPage();
                $this->section($title.' (continued)');
            }
            $header();
            $this->paragraph('No records match these filters.');
        }
        $this->y -= 8;
    }

    /** @return list<string> */
    private function wrap(string $text, float $width, float $size = self::BODY_SIZE, bool $bold = false): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', $text) ?: [''] as $paragraph) {
            $line = '';
            foreach (preg_split('/\s+/u', trim($paragraph)) ?: [''] as $word) {
                $candidate = $line === '' ? $word : $line.' '.$word;
                if ($this->textWidth($candidate, $size, $bold) <= $width) {
                    $line = $candidate;

                    continue;
                }
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                foreach (mb_str_split($word) as $character) {
                    if ($line !== '' && $this->textWidth($line.$character, $size, $bold) > $width) {
                        $lines[] = $line;
                        $line = '';
                    }
                    $line .= $character;
                }
            }
            $lines[] = $line;
        }

        return $lines;
    }

    private function textWidth(string $text, float $size, bool $bold = false): float
    {
        $upper = $bold
            ? [722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611]
            : [667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611];
        $lower = $bold
            ? [556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500]
            : [556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500];
        $points = 0;
        foreach (mb_str_split($text) as $character) {
            $code = mb_ord($character);
            $points += match (true) {
                $code >= 65 && $code <= 90 => $upper[$code - 65],
                $code >= 97 && $code <= 122 => $lower[$code - 97],
                $code >= 48 && $code <= 57 => 556,
                in_array($character, [' ', '.', ',', ':', ';', '/', '!', "'"], true) => 278,
                in_array($character, ['(', ')', '[', ']', '-'], true) => 333,
                default => 600,
            };
        }

        return $points * $size / 1000 * 1.02;
    }

    /** @return array{background: list<float>, ink: list<float>} */
    private function statusTone(string $label): array
    {
        $label = strtolower(trim($label));

        return match (true) {
            in_array($label, ['paid', 'approved', 'completed', 'delivered / collected', 'recycled / repurposed', 'composted'], true) => ['background' => [0.929, 0.969, 0.933], 'ink' => [0.082, 0.502, 0.239]],
            in_array($label, ['pending', 'payment pending', 'pickup scheduled', 'in storage'], true) => ['background' => [0.99, 0.96, 0.87], 'ink' => [0.51, 0.34, 0.08]],
            in_array($label, ['failed', 'rejected', 'cancelled'], true) => ['background' => [0.99, 0.93, 0.93], 'ink' => [0.61, 0.19, 0.22]],
            $label === 'free' || str_starts_with($label, 'borrow') => ['background' => [0.90, 0.96, 0.94], 'ink' => [0.09, 0.39, 0.33]],
            in_array($label, ['confirmed', 'preparing for collection / delivery', 'ready for collection', 'in transit'], true) => ['background' => [0.92, 0.95, 0.98], 'ink' => [0.14, 0.32, 0.49]],
            default => ['background' => [0.980, 0.988, 0.980], 'ink' => self::INK],
        };
    }

    /** @param list<float|int> $fill */
    private function box(float $x, float $y, float $width, float $height, array $fill, float $lineWidth = 0.8): void
    {
        $this->page .= sprintf("%.3F %.3F %.3F rg 0.796 0.835 0.882 RG %.2F w %.2F %.2F %.2F %.2F re %s\n", ...[...$fill, $lineWidth, $x, $y, $width, $height, $lineWidth === 0.0 ? 'f' : 'B']);
    }

    /** @param list<float|int> $color */
    private function text(float $x, float $y, string $value, float $size, bool $bold = false, array $color = self::INK): void
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        $value = $encoded === false ? '' : $encoded;
        $value = preg_replace('/[\x00-\x1F\x7F]/', ' ', $value) ?? '';
        $value = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
        $this->page .= sprintf("BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, ...[...$color, $x, $y, $value]);
    }

    private function assemble(): string
    {
        $objects = [1 => '', 2 => '', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $kids = [];
        $total = count($this->pages);
        foreach ($this->pages as $index => $stream) {
            $this->page = $stream;
            $this->page .= sprintf("0.796 0.835 0.882 RG 0.6 w %.2F 38 m %.2F 38 l S\n", self::MARGIN, self::WIDTH - self::MARGIN);
            $this->text(self::MARGIN, 24, 'EcoCycle Malaysia - Administrative Report | Page '.($index + 1).' of '.$total, 8.5, false, [0.45, 0.51, 0.59]);
            $stream = $this->page;
            $pageId = 5 + $index * 2;
            $streamId = $pageId + 1;
            $kids[] = $pageId.' 0 R';
            $objects[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::WIDTH, $this->pageHeights[$index], $streamId);
            $objects[$streamId] = '<< /Length '.strlen($stream).">>\nstream\n".$stream.'endstream';
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$total.' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n<< /Size ".count($offsets).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }
}
