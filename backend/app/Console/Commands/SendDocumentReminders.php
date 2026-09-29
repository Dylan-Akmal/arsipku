<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\ReminderLog;
use App\Notifications\DocumentExpiringNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendDocumentReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Kirim pengingat untuk dokumen yang mendekati masa berlaku, sesuai preferensi tiap pengguna';

    public function handle(): int
    {
        $today = today();
        $sent = 0;

        // Hanya dokumen aktif dengan tanggal berlaku yang diproses
        Document::query()
            ->with(['user.reminderSetting'])
            ->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today)
            ->chunkById(100, function ($documents) use ($today, &$sent) {
                foreach ($documents as $document) {
                    $daysUntil = $today->diffInDays($document->expiry_date, false);
                    $daysBefore = $document->user->reminderSetting?->days_before ?? [30, 14, 7, 1];

                    if (! in_array((int) $daysUntil, $daysBefore, true)) {
                        continue;
                    }

                    // Cek riwayat agar tidak mengirim dua kali untuk tahap yang sama
                    $alreadySent = ReminderLog::where('document_id', $document->id)
                        ->where('expiry_date', $document->expiry_date)
                        ->where('days_before', $daysUntil)
                        ->where('channel', 'email')
                        ->exists();

                    if ($alreadySent) {
                        continue;
                    }

                    try {
                        $document->user->notify(new DocumentExpiringNotification($document, (int) $daysUntil));

                        ReminderLog::create([
                            'document_id' => $document->id,
                            'expiry_date' => $document->expiry_date,
                            'days_before' => $daysUntil,
                            'channel' => 'email',
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);

                        $sent++;
                    } catch (\Throwable $e) {
                        ReminderLog::create([
                            'document_id' => $document->id,
                            'expiry_date' => $document->expiry_date,
                            'days_before' => $daysUntil,
                            'channel' => 'email',
                            'status' => 'failed',
                            'error_message' => $e->getMessage(),
                        ]);

                        Log::error('Gagal mengirim pengingat dokumen', [
                            'document_id' => $document->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Pengingat terkirim: {$sent}");

        return self::SUCCESS;
    }
}