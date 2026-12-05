<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

class ReportExportService
{
    private const MONEY_FORMAT = '₱#,##0.00';

    public function sales(iterable $orders, array $summary, array $context): string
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
            ['Period', "{$context['from']} – {$context['to']}"],
            ['Station', $context['station']],
            ['Payment Method', $context['payment']],
            ...($context['search'] === '' ? [] : [['Search', $context['search']]]),
            ['Generated', $this->manilaNow()],
        ] as $metadata) {
            $writer->addRow(Row::fromValuesWithStyles($metadata, null, [0 => $this->labelStyle()]));
        }
        $writer->addRow(Row::fromValues([]));
        $money = $this->moneyStyle();
        foreach ([
            ['Total Sales', (float) $summary['totalSales'], $money],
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
            $writer->addRow(Row::fromValuesWithStyles([
                $orderedAt, $orderedAt, $order->order_number, $order->transaction_type === 'MISC' ? 'MISC' : 'Product Sale',
                $order->customer?->display_name ?? 'Walk-in', $order->payment_method === 'credit' ? 'Credit / Utang' : 'Cash',
                $order->station->name, $order->cashier->name, str_replace('_', ' ', $order->status),
                (float) $order->voidAmount(), (float) $order->netAmount(),
            ], null, [0 => $this->dateStyle(), 1 => $this->timeStyle(), 9 => $money, 10 => $money]));
        }
        if (! $hasOrders) {
            $writer->addRow(Row::fromValues(['No sales transactions found for the selected filters.']));
        }
        $sheet->setAutoFilter(new AutoFilter(0, $headerRow, 10, $headerRow + $summary['transactions']));
        $sheet->setSheetView((new SheetView)->setFreezeRow($headerRow + 1));
        $writer->close();

        return $path;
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
