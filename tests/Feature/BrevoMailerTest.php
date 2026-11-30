<?php

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport;

test('the brevo mailer sends through the Brevo API with the key from the settings', function () {
    config(['services.brevo.key' => 'test-api-key']);

    $transport = Mail::mailer('brevo')->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(BrevoApiTransport::class)
        ->and((string) $transport)->toBe('brevo+api://api.brevo.com');
});
