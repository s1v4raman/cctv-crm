<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentSequenceService
{
    /**
     * Compute Indian Financial Year key (April-March), e.g. "26-27".
     */
    public static function financialYearKey(?string $dateString = null): string
    {
        $date = $dateString ? Carbon::parse($dateString) : now();
        $fyStart = $date->month >= 4 ? $date->year : $date->year - 1;
        $fyEnd = $fyStart + 1;

        return substr((string) $fyStart, -2) . '-' . substr((string) $fyEnd, -2);
    }

    /**
     * Preview the next sequential Project Code without incrementing the sequence.
     * Format: PRJ/YY-YY/XX (e.g. PRJ/26-27/01)
     */
    public static function peekNextProjectNumber(?string $dateString = null): string
    {
        $dateKey = self::financialYearKey($dateString);
        $lastSeq = (int) (DocumentSequence::where('type', 'project')->where('year', $dateKey)->value('last_number') ?? 0);
        $nextSeq = $lastSeq + 1;

        do {
            $code = 'PRJ/' . $dateKey . '/' . str_pad((string) $nextSeq, 2, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (\App\Models\Project::withTrashed()->where('project_code', $code)->exists());

        return $code;
    }

    /**
     * Generate the next sequential Project Code safely inside a database transaction with lockForUpdate.
     * Format: PRJ/YY-YY/XX (e.g. PRJ/26-27/01)
     */
    public static function nextProjectNumber(?string $dateString = null): string
    {
        $dateKey = self::financialYearKey($dateString);
        $type = 'project';

        return DB::transaction(function () use ($type, $dateKey) {
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            do {
                $sequence->increment('last_number');
                $sequence->refresh();
                $code = 'PRJ/' . $dateKey . '/' . str_pad((string) $sequence->last_number, 2, '0', STR_PAD_LEFT);
            } while (\App\Models\Project::withTrashed()->where('project_code', $code)->exists());

            return $code;
        });
    }

    /**
     * Generate the next sequential Payment Receipt number safely inside a database transaction with lockForUpdate.
     * Format: REC/YY-YY/XX (e.g. REC/26-27/01)
     */
    public static function nextReceiptNumber(?string $dateString = null): string
    {
        $dateKey = self::financialYearKey($dateString);
        $type = 'payment_receipt';

        return DB::transaction(function () use ($type, $dateKey) {
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            do {
                $sequence->increment('last_number');
                $sequence->refresh();
                $receiptNo = 'REC/' . $dateKey . '/' . str_pad((string) $sequence->last_number, 2, '0', STR_PAD_LEFT);
            } while (\App\Models\Payment::where('receipt_no', $receiptNo)->exists());

            return $receiptNo;
        });
    }

    /**
     * Generate the next sequential Quotation / Delivery Challan / Tax Invoice number
     * safely inside a database transaction with lockForUpdate.
     */
    public static function nextQuotationDocumentNumber(string $docType, string $format = '1', ?string $dateString = null): string
    {
        $docType = in_array($docType, ['quotation', 'challan', 'invoice'], true) ? $docType : 'quotation';
        $dateKey = self::financialYearKey($dateString);
        $type = 'quotation_' . $docType;

        return DB::transaction(function () use ($type, $docType, $format, $dateKey) {
            if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                $maxSeq = 0;
                $query = \App\Models\Quotation::query();
                if ($docType === 'quotation') {
                    $query->where(fn ($q) => $q->where('doc_type', 'quotation')->orWhereNull('doc_type'));
                } else {
                    $query->where('doc_type', $docType);
                }
                foreach ($query->get(['quotation_no', 'quotation_date', 'created_at']) as $existing) {
                    $d = $existing->quotation_date ?? $existing->created_at;
                    $existingFy = self::financialYearKey($d ? (string) $d : null);
                    if ($existingFy === $dateKey && preg_match('/(\d+)$/', (string) ($existing->quotation_no ?? ''), $m)) {
                        $maxSeq = max($maxSeq, (int) $m[1]);
                    }
                }
                try {
                    DocumentSequence::create([
                        'type'        => $type,
                        'year'        => $dateKey,
                        'last_number' => $maxSeq,
                    ]);
                } catch (\Throwable $ignored) {
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            do {
                $sequence->increment('last_number');
                $sequence->refresh();
                $candidate = \App\Models\Quotation::buildFormattedNumber($docType, $format, $dateKey, (int) $sequence->last_number);
            } while (\App\Models\Quotation::where('quotation_no', $candidate)->exists());

            return $candidate;
        });
    }

    /**
     * Generate the next sequential Vendor Payment reference safely inside a database transaction with lockForUpdate.
     * Format: {PREFIX}/YY-YY/VPAY/XX (e.g. PITS/26-27/VPAY/01)
     */
    public static function nextVendorPaymentNumber(string $format = '1', ?string $dateString = null): string
    {
        $dateKey = self::financialYearKey($dateString);
        $type = 'vendor_payment';
        $prefix = match ($format) {
            '2'      => 'NP',
            '3', '4' => 'LP',
            default  => 'PITS',
        };

        return DB::transaction(function () use ($type, $dateKey, $prefix) {
            if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                $maxSeq = 0;
                foreach (\App\Models\VendorPayment::query()->get(['payment_reference', 'payment_date', 'created_at']) as $existing) {
                    $d = $existing->payment_date ?? $existing->created_at;
                    $existingFy = self::financialYearKey($d ? (string) $d : null);
                    if ($existingFy === $dateKey && preg_match('/(\d+)$/', (string) ($existing->payment_reference ?? ''), $m)) {
                        $maxSeq = max($maxSeq, (int) $m[1]);
                    }
                }
                try {
                    DocumentSequence::create([
                        'type'        => $type,
                        'year'        => $dateKey,
                        'last_number' => $maxSeq,
                    ]);
                } catch (\Throwable $ignored) {
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            do {
                $sequence->increment('last_number');
                $sequence->refresh();
                $ref = $prefix . '/' . $dateKey . '/VPAY/' . str_pad((string) $sequence->last_number, 2, '0', STR_PAD_LEFT);
            } while (\App\Models\VendorPayment::where('payment_reference', $ref)->exists());

            return $ref;
        });
    }

    /**
     * Generate the next sequential purchase order number safely inside a database transaction with lockForUpdate.
     * Format: {PREFIX}/YY-YY/PO/N (e.g. PITS/26-27/PO/8, NP/26-27/PO/8, LP/26-27/PO/8)
     */
    public static function nextPurchaseOrderNumber(?string $dateString = null, string $format = '1'): string
    {
        $date = $dateString ? Carbon::parse($dateString) : now();
        $fyStart = $date->month >= 4 ? $date->year : $date->year - 1;
        $fyEnd = $fyStart + 1;
        $dateKey = substr((string) $fyStart, -2) . '-' . substr((string) $fyEnd, -2);
        $type = 'purchase_order';
        $prefix = match ($format) {
            '2'      => 'NP',
            '3', '4' => 'LP',
            default  => 'PITS',
        };

        return DB::transaction(function () use ($type, $dateKey, $prefix) {
            // Ensure sequence record exists using atomic upsert
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                // Fallback for non-postgres or SQLite
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            $sequence->increment('last_number');
            $sequence->refresh();

            return $prefix . '/' . $dateKey . '/PO/' . $sequence->last_number;
        });
    }

    /**
     * Generate the next sequential Goods Receipt Note number safely inside a database transaction with lockForUpdate.
     * Format: GRN/YY-YY/XX (e.g. GRN/26-27/01)
     */
    public static function nextGoodsReceiptNumber(?string $dateString = null): string
    {
        $date = $dateString ? Carbon::parse($dateString) : now();
        $fyStart = $date->month >= 4 ? $date->year : $date->year - 1;
        $fyEnd = $fyStart + 1;
        $dateKey = substr((string) $fyStart, -2) . '-' . substr((string) $fyEnd, -2);
        $type = 'goods_receipt';

        return DB::transaction(function () use ($type, $dateKey) {
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            $sequence->increment('last_number');
            $sequence->refresh();

            return 'GRN/' . $dateKey . '/' . str_pad((string) $sequence->last_number, 2, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate the next sequential Vendor Bill number safely inside a database transaction with lockForUpdate.
     * Format: BILL-YYYYMMDD-XXXX
     */
    public static function nextVendorBillNumber(?string $dateString = null): string
    {
        $date = $dateString ? Carbon::parse($dateString) : now();
        $dateKey = $date->format('Ymd');
        $type = 'vendor_bill';

        return DB::transaction(function () use ($type, $dateKey) {
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            $sequence->increment('last_number');
            $sequence->refresh();

            return 'BILL-' . $dateKey . '-' . str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate the next sequential Purchase Return number safely inside a database transaction with lockForUpdate.
     * Format: PR-YYYYMMDD-XXXX
     */
    public static function nextPurchaseReturnNumber(?string $dateString = null): string
    {
        $date = $dateString ? Carbon::parse($dateString) : now();
        $dateKey = $date->format('Ymd');
        $type = 'purchase_return';

        return DB::transaction(function () use ($type, $dateKey) {
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            $sequence->increment('last_number');
            $sequence->refresh();

            return 'PR-' . $dateKey . '-' . str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate the next sequential Debit Note number safely inside a database transaction with lockForUpdate.
     * Format: DN-YYYYMMDD-XXXX
     */
    public static function nextDebitNoteNumber(?string $dateString = null): string
    {
        $date = $dateString ? Carbon::parse($dateString) : now();
        $dateKey = $date->format('Ymd');
        $type = 'debit_note';

        return DB::transaction(function () use ($type, $dateKey) {
            try {
                DB::statement("
                    INSERT INTO document_sequences (type, year, last_number, created_at, updated_at)
                    VALUES (?, ?, 0, NOW(), NOW())
                    ON CONFLICT (type, year) DO NOTHING
                ", [$type, $dateKey]);
            } catch (\Throwable $e) {
                if (!DocumentSequence::where('type', $type)->where('year', $dateKey)->exists()) {
                    try {
                        DocumentSequence::create([
                            'type'        => $type,
                            'year'        => $dateKey,
                            'last_number' => 0,
                        ]);
                    } catch (\Throwable $ignored) {
                    }
                }
            }

            /** @var DocumentSequence $sequence */
            $sequence = DocumentSequence::where('type', $type)
                ->where('year', $dateKey)
                ->lockForUpdate()
                ->first();

            $sequence->increment('last_number');
            $sequence->refresh();

            return 'DN-' . $dateKey . '-' . str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT);
        });
    }
}
