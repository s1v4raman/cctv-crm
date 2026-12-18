<?php

use App\Models\DocumentSequence;
use App\Models\Payment;
use App\Models\Project;
use App\Services\DocumentSequenceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // 1. Re-format all existing projects (including soft-deleted) to PRJ/YY-YY/NN
            $projects = Project::withTrashed()
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $projectCounters = [];
            foreach ($projects as $project) {
                $refDate = $project->start_date?->format('Y-m-d') ?? $project->created_at?->format('Y-m-d');
                $fy = DocumentSequenceService::financialYearKey($refDate);
                $projectCounters[$fy] = ($projectCounters[$fy] ?? 0) + 1;
                $newCode = 'PRJ/' . $fy . '/' . str_pad((string) $projectCounters[$fy], 2, '0', STR_PAD_LEFT);

                DB::table('projects')
                    ->where('id', $project->id)
                    ->update(['project_code' => $newCode]);
            }

            foreach ($projectCounters as $fy => $lastNumber) {
                DocumentSequence::updateOrCreate(
                    ['type' => 'project', 'year' => $fy],
                    ['last_number' => $lastNumber]
                );
            }

            // 2. Re-format all existing payment receipts to REC/YY-YY/NN
            $payments = Payment::query()
                ->orderBy('paid_on')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $receiptCounters = [];
            foreach ($payments as $payment) {
                $refDate = $payment->paid_on?->format('Y-m-d') ?? $payment->created_at?->format('Y-m-d');
                $fy = DocumentSequenceService::financialYearKey($refDate);
                $receiptCounters[$fy] = ($receiptCounters[$fy] ?? 0) + 1;
                $newReceiptNo = 'REC/' . $fy . '/' . str_pad((string) $receiptCounters[$fy], 2, '0', STR_PAD_LEFT);

                DB::table('payments')
                    ->where('id', $payment->id)
                    ->update(['receipt_no' => $newReceiptNo]);
            }

            foreach ($receiptCounters as $fy => $lastNumber) {
                DocumentSequence::updateOrCreate(
                    ['type' => 'payment_receipt', 'year' => $fy],
                    ['last_number' => $lastNumber]
                );
            }
        });
    }

    public function down(): void
    {
        // Non-destructive format standardization; no rollback needed.
    }
};
