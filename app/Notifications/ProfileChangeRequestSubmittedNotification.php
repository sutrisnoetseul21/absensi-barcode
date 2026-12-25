<?php

namespace App\Notifications;

use App\Models\StudentProfileChangeRequest;
use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProfileChangeRequestSubmittedNotification extends Notification implements ShouldQueue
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
            'type'         => 'profile_change_request',
            'id'           => (string) $this->changeRequest->id,
            'event_status' => 'pending',
            'meta'         => $payload['meta'],
        ];
    }

    public function toFcm(mixed $notifiable): array
    {
        $payload = $this->buildPayload();

        return [
            'title'        => $payload['title'],
            'body'         => $payload['body'],
            'type'         => 'profile_change_request',
            'related_id'   => (string) $this->changeRequest->id,
            'event_status' => 'pending',
            'data'         => [
                'type' => 'profile_change_request',
                'id'   => (string) $this->changeRequest->id,
            ],
        ];
    }

    private function buildPayload(): array
    {
        $this->changeRequest->loadMissing(['student.enrollmentAktif.kelas']);
        $studentName = $this->changeRequest->student->name ?? 'Siswa';
        $className   = $this->changeRequest->student->enrollmentAktif->kelas->name ?? '-';

        $fields = [];
        if ($this->changeRequest->new_address !== $this->changeRequest->old_address) {
            $fields[] = 'Alamat';
        }
        if ($this->changeRequest->new_no_hp !== $this->changeRequest->old_no_hp) {
            $fields[] = 'No. HP';
        }
        $fieldsText = !empty($fields) ? implode(' & ', $fields) : 'Profil';

        $title = "Ajuan Perubahan Data: {$studentName}";
        $body  = "{$studentName} ({$className}) mengajukan perubahan {$fieldsText}. Silakan tinjau & konfirmasi.";

        return [
            'title' => $title,
            'body'  => $body,
            'meta'  => [
                'change_request_id' => (string) $this->changeRequest->id,
                'student_id'        => (string) $this->changeRequest->student_id,
                'student_name'      => $studentName,
                'class_name'        => $className,
                'old_address'       => $this->changeRequest->old_address,
                'new_address'       => $this->changeRequest->new_address,
                'old_no_hp'         => $this->changeRequest->old_no_hp,
                'new_no_hp'         => $this->changeRequest->new_no_hp,
                'changed_fields'    => $fields,
            ],
        ];
    }
}
