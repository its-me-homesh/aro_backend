<?php

namespace App\Traits;

use App\Mail\CommonMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

trait MailTrait
{

    public function sendEmail($to, $subject, $message)
    {
        $to = 'homesh3007@gmail.com';
        try {
            Mail::to($to)->queue(new CommonMail($subject, $message));
            Log::info("Email sent to $to with subject '$subject'");
        } catch (\Exception $e) {
            Log::error("Failed to send email: " . $e->getMessage());
        }
    }
    public function sendEmailWithAttachment($to, $subject, $message, $attachments = [])
    {
        Log::info('Sending email to: ' . $to . ', Subject: ' . $subject . ', Message: ' . $message . ', Attachments: ' . json_encode($attachments));
    }
}
