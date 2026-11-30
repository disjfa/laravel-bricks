<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\FormSubmissionReceived;
use App\Models\User;
use App\Notifications\FormSubmitted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Emails a new submission to the addresses of the form, or to the admins when it has none. Queued, so a mail
 * server that is down does not fail the form for the visitor (with the sync queue it still runs in the request).
 */
class SendFormSubmissionNotification implements ShouldQueue
{
    public function handle(FormSubmissionReceived $event): void
    {
        $notification = new FormSubmitted($event->submission);
        $recipients = $event->submission->form->notificationRecipients();

        if ($recipients === []) {
            // Not User::role(): that throws when the admin role was not seeded yet.
            $admins = User::query()->whereHas('roles', fn ($roles) => $roles->where('name', UserRole::Admin->value))->get();

            Notification::send($admins, $notification);

            return;
        }

        Notification::route('mail', $recipients)->notify($notification);
    }
}
