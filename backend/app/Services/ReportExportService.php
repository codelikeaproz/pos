<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

class ReportExportService
{
    private const MONEY_FORMAT = '"₱"#,##0.00';

    public function auditLogs(iterable $records, int $count, array $context): string
    {
        $path = $this->path('audit-logs');
        $options = new Options;
        $options->SHOULD_CREATE_NEW_SHEETS_AUTOMATICALLY = false;
        $writer = new Writer($options);
        try {
            $writer->openToFile($path);
            try {
                $sheet = $writer->getCurrentSheet()->setName('Audit Logs');
                $sheet->setColumnWidth(25, 1, 2, 4, 7, 9);
                $sheet->setColumnWidth(19, 3, 5);
                $sheet->setColumnWidth(32, 6);
                $sheet->setColumnWidth(48, 8);
                $writer->addRow($this->dataRow(['AUDIT LOGS'], [$this->titleStyle()]));
                foreach ([
                    ['Period (Manila)', $context['from'].' to '.$context['to']],
                    ['Station', $context['station']],
                    ['Generated', $context['generatedAt']],
                    ['Records', $count],
                ] as $row) {
                    $writer->addRow($this->dataRow($row));
                }
                $writer->addRow(Row::fromValues(['Date & Time', 'Employee', 'Role', 'Station', 'Category',
                    'Activity', 'Reference', 'Details', 'Audit Event'], $this->headerStyle()));
                $sheet->setAutoFilter(new AutoFilter(0, 6, 8, 6 + $count));
                $date = (new Style)->setFormat('mmm d, yyyy h:mm AM/PM');
                $wrap = (new Style)->setShouldWrapText();
                $money = $this->moneyStyle();
                $changes = $writer->addNewSheetAndMakeItCurrent()->setName('Changes');
                $changes->setColumnWidth(25, 1, 2, 4, 6, 7, 8);
                $changes->setColumnWidth(32, 3, 5);
                $writer->addRow(Row::fromValues(['Date & Time', 'Audit Event', 'Activity', 'Employee',
                    'Field', 'Previous Value', 'Updated Value', 'Context'], $this->headerStyle()));
                $changeCount = 0;
                foreach ($records as $record) {
                    $event = 'AUD-'.$record['id'];
                    $timestamp = CarbonImmutable::parse($record['dateTime'])->setTimezone('Asia/Manila');
                    $writer->setCurrentSheet($sheet);
                    $writer->addRow($this->dataRow([
                        $timestamp, $record['employee'], $record['role'], $record['station'], $record['category'],
                        $record['activity'], $record['reference'], $record['summary'], $event,
                    ], [0 => $date, 1 => $wrap, 3 => $wrap, 7 => $wrap]));
                    $writer->setCurrentSheet($changes);
                    $groups = ['Recorded Values' => $record['fields'], 'Recorded Context' => $record['context']];
                    foreach ($record['items'] as $index => $item) {
                        $groups['Item '.($index + 1)] = $item;
                    }
                    foreach ($groups as $group => $fields) {
                        foreach ($fields as $field) {
                            if ($changeCount >= 1048575) {
                                throw ValidationException::withMessages(['from' => 'Too many recorded values for one workbook. Narrow the filters and try again.']);
                            }
                            $asCell = fn (?string $value) => $field['money'] && $value !== null
                                ? (strlen(ltrim(str_replace('.', '', $value), '-0')) <= 15 ? (float) $value : '₱'.$value)
                                : $value;
                            $writer->addRow($this->dataRow([
                                $timestamp, $event, $record['activity'], $record['employee'], $field['label'],
                                $asCell($field['before']), $asCell($field['after']), $group,
                            ], [0 => $date, 5 => $field['money'] ? $money : $wrap, 6 => $field['money'] ? $money : $wrap]));
                            $changeCount++;
                        }
                    }
                }
                $changes->setAutoFilter(new AutoFilter(0, 1, 7, 1 + $changeCount));
                if ($count === 0) {
                    $writer->setCurrentSheet($sheet);
                    $writer->addRow(Row::fromValues(['No Audit Logs match the selected filters.']));
                }
            } finally {
                $writer->close();
            }
        } catch (Throwable $failure) {
            @unlink($path);
            throw $failure;
        }

        return $path;
    }

    public function sales(iterable $orders, array $summary, array $context, iterable $refunds = []): string
    {
        $path = $this->path('sales-report');
        $options = new Options;
        $options->mergeCells(0, 1, 10, 1);
        $options->setPageSetup(new PageSetup(PageOrientation::LANDSCAPE, PaperSize::Legal, fitToHeight: 0, fitToWidth: 1));
        $writer = new Writer($options);
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet()->setName('Sales Report');
        $sheet->setColumnWidth(34, 1);
        $sheet->setColumnWidth(34, 2);
        $sheet->setColumnWidth(17, 3);
        $sheet->setColumnWidth(26, 4);
        $sheet->setColumnWidth(19, 5);
        $sheet->setColumnWidth(24, 6, 7);
        $sheet->setColumnWidth(17, 8, 10);
        $sheet->setColumnWidth(22, 9, 11);

        $writer->addRow(Row::fromValues(['UNIVERSITY HOMESTAY POS'], $this->titleStyle()));
        $writer->addRow(Row::fromValues(['SALES REPORT'], $this->subtitleStyle()));
        $writer->addRow(Row::fromValues([]));
        foreach ([
            ['Period', "{$context['from']} - {$context['to']}"],
            ['Station', $context['station']],
            ['Payment Method', $context['payment']],
            ...($context['search'] === '' ? [] : [['Search', $context['search']]]),
            ['Date and Time Generated', $context['generatedAt']],
        ] as $metadata) {
            $writer->addRow($this->dataRow($metadata, [0 => $this->labelStyle()]));
        }
        $writer->addRow(Row::fromValues([]));

        $money = $this->moneyStyle();
        $date = (new Style)->setFormat('mmm d, yyyy h:mm AM/PM');
        $wrap = (new Style)->setShouldWrapText();
        $totalStyle = $this->labelStyle()->setBackgroundColor('EAF4ED');
        $totalMoney = (clone $totalStyle)->setFormat(self::MONEY_FORMAT);
        $salesCount = $summary['transactions'];
        $refundCount = $summary['refundCount'];
        foreach ([
            ['Cash / Product Sale', $summary['cashProductSales']],
            ['Customer Receivable', $summary['customerReceivableSales']],
            ['MISC', $summary['miscSales']],
            ['Sales Before Refunds', $summary['totalSales']],
            ['Senior Discounts', $summary['seniorDiscounts']],
            ['Void Sales', $summary['voidSales']],
            ["Refunds ({$refundCount})", $summary['economicRefunds']],
        ] as [$label, $amount]) {
            $writer->addRow($this->dataRow([$label, (float) $amount], [$this->labelStyle(), $money]));
        }
        $countLabel = $salesCount === 1 ? '1 transaction' : "{$salesCount} transactions";
        $writer->addRow($this->dataRow(["Total Net Sales ({$countLabel})", (float) $summary['netEconomicSales']], [$totalStyle, $totalMoney]));
        $writer->addRow(Row::fromValues([]));
        $headerRow = $writer->getWrittenRowCount() + 1;
        $writer->addRow(Row::fromValues(['Date & Time', 'Order No.', 'Type', 'Customer', 'MOP', 'Station', 'Cashier', 'Discount', 'Status', 'Void', 'Sales Amount'], $this->headerStyle()));
        foreach ($orders as $order) {
            $status = match ($order->status) {
                'VOIDED' => 'Fully Voided',
                default => ucwords(strtolower(str_replace('_', ' ', $order->status))),
            };
            $writer->addRow($this->dataRow([
                $order->ordered_at->setTimezone('Asia/Manila'), $order->order_number, $this->transactionType($order->transaction_type),
                $order->customer?->display_name ?? 'Walk-in', $order->payment_method === 'credit' ? 'Credit / Utang' : 'Cash',
                $order->station->name, $order->cashier->name, (float) $order->discount_amount, $status,
                (float) $order->voidAmount(), (float) $order->netAmount(),
            ], [0 => $date, 1 => $wrap, 3 => $wrap, 5 => $wrap, 6 => $wrap, 7 => $money, 9 => $money, 10 => $money]));
        }
        if ($salesCount === 0) {
            $writer->addRow(Row::fromValues(['No sales transactions found for the selected filters.']));
        }
        $sheet->setAutoFilter(new AutoFilter(0, $headerRow, 10, $headerRow + $salesCount));
        $writer->addRow(Row::fromValuesWithStyles([
            'Total Sales Before Refunds', null, null, null, null, null, null,
            (float) $summary['seniorDiscounts'], null, (float) $summary['voidSales'], (float) $summary['totalSales'],
        ], $totalStyle, [7 => $totalMoney, 9 => $totalMoney, 10 => $totalMoney]));

        // The installed OpenSpout SheetView unconditionally emits the invalid showZeroes attribute.
        $refundSheet = $writer->addNewSheetAndMakeItCurrent()->setName('Refund Transactions');
        $refundSheet->setColumnWidth(30, 1, 2);
        $refundSheet->setColumnWidth(26, 3, 12);
        $refundSheet->setColumnWidth(17, 4);
        $refundSheet->setColumnWidth(20, 9);
        $refundSheet->setColumnWidth(23, 5, 6, 7, 11);
        $refundSheet->setColumnWidth(42, 8);
        $refundSheet->setColumnWidth(33, 10);
        $writer->addRow(Row::fromValues([
            'Refund No.', 'Original O.R.', 'Date & Time', 'Type', 'Station', 'Original Cashier', 'Processed By',
            'Reason', 'Refund Amount', 'Status', 'Confirmed By', 'Date Confirmed',
        ], $this->headerStyle()));
        foreach ($refunds as $refund) {
            $confirmed = $refund->payout?->paid_at && $refund->payout->paid_at < $context['asOf'];
            $status = match (true) {
                $confirmed => 'Completed',
                bccomp($refund->cash_refund_amount, '0', 2) === 0 => 'No Cash Payout',
                $refund->payout !== null => 'Pending',
                default => 'Needs Review',
            };
            if (bccomp($refund->receivable_adjustment_amount, '0', 2) > 0) {
                $status .= ' (Credit reduction)';
            } elseif ($refund->payout?->funding_source === 'ACCOUNTING_REFUND_FUNDS') {
                $status .= ' (Historical Accounting payout)';
            }
            $writer->addRow($this->dataRow([
                $refund->refund_number, $refund->order->or_number,
                $refund->refunded_at->setTimezone('Asia/Manila'), $this->transactionType($refund->order->transaction_type),
                $refund->order->station->name, $refund->order->cashier->name, $refund->processor->name,
                $refund->reason, (float) $refund->refund_amount, $status,
                $confirmed ? $refund->payout->paidBy?->name : null,
                $confirmed ? $refund->payout->paid_at->setTimezone('Asia/Manila') : null,
            ], [0 => $wrap, 1 => $wrap, 2 => $date, 4 => $wrap, 5 => $wrap, 6 => $wrap, 7 => $wrap, 8 => $money, 9 => $wrap, 10 => $wrap, 11 => $date]));
        }
        if ($refundCount === 0) {
            $writer->addRow(Row::fromValues(['No refunds found for the selected filters.']));
        }
        $refundSheet->setAutoFilter(new AutoFilter(0, 1, 11, 1 + $refundCount));
        $writer->addRow(Row::fromValuesWithStyles([
            "Total Refunds ({$refundCount})", null, null, null, null, null, null, null, (float) $summary['economicRefunds'],
        ], $totalStyle, [8 => $totalMoney]));
        $writer->close();

        return $path;
    }

    private function transactionType(string $type): string
    {
        return $type === 'MISC' ? 'MISC' : 'Product Sale';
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
        return (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('00491E')->setShouldWrapText();
    }

    private function labelStyle(): Style
    {
        return (new Style)->setFontBold()->setFontColor('00491E');
    }

    private function moneyStyle(): Style
    {
        return (new Style)->setFormat(self::MONEY_FORMAT);
    }
}
