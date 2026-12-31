<?php

namespace App\Notifications;

use App\Models\StudentProfileChangeRequest;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProfileChangeRequestResultNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly StudentProfileChangeRequest $changeRequest
    ) {
        $this->onQueue(config('queue.connections.database.queue', 'default'));
    }

    public function via(mixed $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function toDatabase(mixed $notifiable): array
    {
        $payload = $this->buildPayload();

        return [
            'title'        => $payload['title'],
            'body'         => $payload['body'],
            'type'         => 'profile_change_result',
            'id'           => (string) $this->changeRequest->id,
            'event_status' => (string) $this->changeRequest->status,
            'meta'         => $payload['meta'],
        ];
    }

    public function toFcm(mixed $notifiable): array
    {
        $payload = $this->buildPayload();

        return [
            'title'        => $payload['title'],
            'body'         => $payload['body'],
            'type'         => 'profile_change_result',
            'related_id'   => (string) $this->changeRequest->id,
            'event_status' => (string) $this->changeRequest->status,
            'data'         => [
                'type'         => 'profile_change_result',
                'id'           => (string) $this->changeRequest->id,
                'event_status' => (string) $this->changeRequest->status,
            ],
        ];
    }

    private function buildPayload(): array
    {
        $this->changeRequest->loadMissing(['reviewer']);
        $status = (string) $this->changeRequest->status;
        $reviewerName = $this->changeRequest->reviewer?->display_name
            ?? $this->changeRequest->reviewer?->name
            ?? 'Wali Kelas';

        $fields = [];
        if ($this->changeRequest->new_address !== $this->changeRequest->old_address) {
            $fields[] = 'Alamat';
        }
        if ($this->changeRequest->new_no_hp !== $this->changeRequest->old_no_hp) {
            $fields[] = 'No. HP';
        }
        $fieldsText = !empty($fields) ? implode(' & ', $fields) : 'Profil';

        if ($status === 'approved') {
            $title = "Perubahan {$fieldsText} Disetujui";
            $body  = "Pengajuan perubahan {$fieldsText} Anda telah disetujui oleh {$reviewerName} dan data profil telah diperbarui.";
        } else {
            $note = trim((string) ($this->changeRequest->rejection_reason ?? ''));
            $title = "Perubahan {$fieldsText} Ditolak";
            $body  = "Pengajuan perubahan {$fieldsText} Anda ditolak oleh {$reviewerName}."
                . ($note !== '' ? " Catatan: {$note}" : '');
        }

        return [
            'title' => $title,
            'body'  => $body,
            'meta'  => [
                'change_request_id' => (string) $this->changeRequest->id,
                'status'            => $status,
                'review_note'       => $this->changeRequest->rejection_reason,
                'reviewer_name'     => $reviewerName,
                'changed_fields'    => $fields,
            ],
        ];
    }
}
