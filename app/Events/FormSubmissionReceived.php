<?php

namespace App\Events;

use App\Models\FormSubmission;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A visitor sent a form on the website and the submission is stored. Spam that is caught is not stored and fires
 * nothing. Add a listener in app/Listeners to act on it; SendFormSubmissionNotification emails it.
 */
class FormSubmissionReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public FormSubmission $submission) {}
}
