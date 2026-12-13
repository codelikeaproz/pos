<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ReportExportService
{
    private const MONEY_FORMAT = 'â‚±#,##0.00';

    public function sales(iterable $orders, array $summary, array $context, iterable $refunds = []): string
    {
        $path = $this->path('sales-report');
        $options = new Options;
        $options->mergeCells(0, 1, 10, 1);
        $options->mergeCells(0, 2, 10, 2);
        $writer = new Writer($options);
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet()->setName('Sales Report');
        $sheet->setColumnWidth(13, 1, 2);
        $sheet->setColumnWidth(22, 3, 4);
        $sheet->setColumnWidth(18, 5, 6, 7);
        $sheet->setColumnWidth(16, 8, 9);

        $writer->addRow(Row::fromValues(['University HomeStay POS'], $this->titleStyle()));
        $writer->addRow(Row::fromValues(['Sales Report'], $this->subtitleStyle()));
        $writer->addRow(Row::fromValues([]));
        foreach ([
            ['Period', "{$context['from']} â€“ {$context['to']}"],
            ['Station', $context['station']],
            ['Payment Method', $context['payment']],
            ...($context['search'] === '' ? [] : [['Search', $context['search']]]),
            ['Generated', $this->manilaNow()],
        ] as $metadata) {
            $writer->addRow($this->dataRow($metadata, [0 => $this->labelStyle()]));
        }
        $writer->addRow(Row::fromValues([]));
        $money = $this->moneyStyle();
        foreach ([
            ['Sales Before Refunds', (float) $summary['totalSales'], $money],
            ['Less: Refunds', (float) ($summary['economicRefunds'] ?? 0), $money],
            ['Total Net Sales', (float) ($summary['netEconomicSales'] ?? $summary['totalSales']), $money],
            ['Refund Count', $summary['refundCount'] ?? 0, null],
            ['Product Sales', (float) $summary['productSales'], $money],
            ['MISC', (float) $summary['miscSales'], $money],
            ['Void Sales', (float) $summary['voidSales'], $money],
            ['Transactions', $summary['transactions'], null],
            ['Credit / Utang', (float) $summary['creditSales'], $money],
            ['Senior Discounts', (float) $summary['seniorDiscounts'], $money],
            ['Cash / Product Sale', (float) $summary['cashProductSales'], $money],
            ['Customer Receivable', (float) $summary['customerReceivableSales'], $money],
        ] as [$label, $value, $style]) {
            $writer->addRow(Row::fromValuesWithStyles([$label, $value], null, [0 => $this->labelStyle(), 1 => $style ?? new Style]));
        }
        $writer->addRow(Row::fromValues([]));
        $headerRow = $writer->getWrittenRowCount() + 1;
        $writer->addRow(Row::fromValues(['Date', 'Time', 'Order Number', 'Type', 'Customer', 'Payment Method', 'Station', 'Cashier', 'Status', 'Void Amount', 'Amount'], $this->headerStyle()));
        $hasOrders = false;
        foreach ($orders as $order) {
            $hasOrders = true;
            $orderedAt = CarbonImmutable::instance($order->ordered_at)->setTimezone('Asia/Manila');
            $writer->addRow($this->dataRow([
                $orderedAt, $orderedAt, $order->order_number, $order->transaction_type === 'MISC' ? 'MISC' : 'Product Sale',
                $order->customer?->display_name ?? 'Walk-in', $order->payment_method === 'credit' ? 'Credit / Utang' : 'Cash',
                $order->station->name, $order->cashier->name, str_replace('_', ' ', $order->status),
                (float) $order->voidAmount(), (float) $order->netAmount(),
            ], [0 => $this->dateStyle(), 1 => $this->timeStyle(), 9 => $money, 10 => $money]));
        }
        if (! $hasOrders) {
            $writer->addRow(Row::fromValues(['No sales transactions found for the selected filters.']));
        }
        $sheet->setAutoFilter(new AutoFilter(0, $headerRow, 10, $headerRow + $summary['transactions']));
        $sheet->setSheetView((new SheetView)->setFreezeRow($headerRow + 1));
        $refundSheet = $writer->addNewSheetAndMakeItCurrent()->setName('Refund Adjustments');
        $refundSheet->setSheetView((new SheetView)->setFreezeRow(2));
        $showHistoricalDebt = (float) ($summary['refundReceivableReductions'] ?? 0) > 0;
        $refundSheet->setColumnWidth(22, ...range(1, $showHistoricalDebt ? 20 : 19));
        $writer->addRow(Row::fromValues([
            'Refund Number', 'Original O.R.', 'Original Order', 'Refund Date', 'Station', 'Original Cashier', 'Refund Processor',
            'Economic Refund', ...($showHistoricalDebt ? ['Historical Credit Debt Reduction'] : []),
            'Confirmed by Period End', 'Pending at Period End', 'Reason', 'Handover Reference', 'Confirmed By', 'Confirmed (Manila)', 'Funding', 'Payment Method', 'Type', 'MISC Reference', 'Original Sale (Manila)',
        ], $this->headerStyle()));
        foreach ($refunds as $refund) {
            $confirmed = $refund->payout?->paid_at && $refund->payout->paid_at < $context['asOf'];
            $writer->addRow($this->dataRow([
                $refund->refund_number, $refund->order->or_number, $refund->order->order_number,
                CarbonImmutable::instance($refund->refunded_at)->setTimezone('Asia/Manila')->format('Y-m-d H:i:s'),
                $refund->station->name, $refund->order->cashier->name, $refund->processor->name,
                (float) $refund->refund_amount,
                ...($showHistoricalDebt ? [$refund->order->payment_method === 'credit' ? (float) $refund->receivable_adjustment_amount : null] : []),
                $confirmed ? (float) $refund->cash_refund_amount : 0.0, $confirmed ? 0.0 : (float) $refund->cash_refund_amount,
                $refund->reason, $confirmed ? $refund->payout->handover_reference : null, $confirmed ? $refund->payout->paidBy?->name : null,
                $confirmed ? $refund->payout->paid_at->setTimezone('Asia/Manila')->format('Y-m-d H:i:s') : null,
                $refund->payout?->funding_source, $refund->order->payment_method, $refund->order->transaction_type, $refund->order->misc_reference_number,
                $refund->order->ordered_at->setTimezone('Asia/Manila')->format('Y-m-d H:i:s'),
            ], array_fill(7, $showHistoricalDebt ? 4 : 3, $money)));
        }
        $payouts = array_filter([
            'Historical Credit Debt Reduction' => (float) ($summary['refundReceivableReductions'] ?? 0),
            'Cash Confirmed by Period End' => (float) ($summary['refundCashConfirmed'] ?? 0),
            'Cash Pending at Period End' => (float) ($summary['refundCashPending'] ?? 0),
            'Cash Payouts Confirmed in Period' => (float) ($summary['payoutsConfirmedInPeriod'] ?? 0),
        ]);
        if ($payouts !== []) {
            $writer->addNewSheetAndMakeItCurrent()->setName('Payout Reconciliation')->setColumnWidth(38, 1);
            $writer->addRow(Row::fromValues(['Measure', 'Amount'], $this->headerStyle()));
            foreach ($payouts as $label => $value) {
                $writer->addRow(Row::fromValuesWithStyles([$label, $value], null, [0 => $this->labelStyle(), 1 => $money]));
            }
        }
        $writer->close();

        return $path;
    }

    private function dataRow(array $values, array $styles = []): Row
    {
        $cells = [];
        foreach ($values as $index => $value) {
            $style = $styles[$index] ?? null;
            $cells[] = is_string($value) && $value !== '' ? new StringCell($value, $style) : Cell::fromValue($value, $style);
        }

        return new Row($cells);
    }

    private function path(string $prefix): string
    {
        $directory = storage_path('app/private/exports');
        File::ensureDirectoryExists($directory);

        return $directory.'/'.$prefix.'-'.bin2hex(random_bytes(8)).'.xlsx';
    }

    private function titleStyle(): Style
    {
        return (new Style)->setFontBold()->setFontSize(16)->setFontColor('FFFFFF')->setBackgroundColor('00491E');
    }

    private function subtitleStyle(): Style
    {
        return (new Style)->setFontBold()->setFontSize(14)->setFontColor('00491E');
    }

    private function headerStyle(): Style
    {
        return (new Style)->setFontBold()->setFontColor('00491E')->setBackgroundColor('FFF2B3')->setShouldWrapText();
    }

    private function labelStyle(): Style
    {
        return (new Style)->setFontBold()->setFontColor('00491E');
    }

    private function moneyStyle(): Style
    {
        return (new Style)->setFormat(self::MONEY_FORMAT);
    }

    private function dateStyle(): Style
    {
        return (new Style)->setFormat('mm/dd/yyyy');
    }

    private function timeStyle(): Style
    {
        return (new Style)->setFormat('hh:mm AM/PM');
    }

    private function manilaNow(): string
    {
        return CarbonImmutable::now('Asia/Manila')->format('F j, Y g:i A');
    }
}
