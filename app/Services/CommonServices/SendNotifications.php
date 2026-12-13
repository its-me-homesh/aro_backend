<?php

namespace App\Services\CommonServices;

use App\Models\User;
use App\Traits\MailTrait;
use Illuminate\Support\Facades\Log;

class SendNotifications
{

    use MailTrait;

    public function sendListingPublishedNotification($listing)
    {
        if (!$listing) {
            Log::error('Listing not found for notification');
            return;
        }

        $users = $this->getUsersToNotify($listing, "Publish Listing");
        if (!$users || count($users) === 0) {
            Log::info('No users to notify for listing ID: ' . $listing->id);
            return;
        }


        foreach ($users as $user) {
            $message = view('mails.listing_status_mail')
                ->with('userName', $user->name)
                ->with('status', 'Published')
                ->with('refNumber', $listing->ref_number)
                ->with('buttonLink', env('FRONT_END_URL') . '/listings/' . $listing->uuid)
                ->with('buttonText', 'View');
            $this->sendEmail(
                $user->email,
                'Listing ' . $listing->ref_number . ' Published',
                $message,
                null
            );
        }
    }

    public function sendListingUnpublishedNotification($listing)
    {
        if (!$listing) {
            Log::error('Listing not found for notification');
            return;
        }
        $users = $this->getUsersToNotify($listing, "Unpublish Listing");
        if (!$users || count($users) === 0) {
            Log::info('No users to notify for listing ID: ' . $listing->id);
            return;
        }

        foreach ($users as $user) {
            $message = view('mails.listing_status_mail')
                ->with('userName', $user->name)
                ->with('status', 'Unpublished')
                ->with('refNumber', $listing->ref_number)
                ->with('buttonLink', env('FRONT_END_URL') . '/listings/' . $listing->uuid)
                ->with('buttonText', 'View');
            $this->sendEmail(
                $user->email,
                'Listing ' . $listing->ref_number . ' Unpublished',
                $message,
                null
            );
        }
    }

    public function sendSMS($to, $message)
    {
        Log::info('SMS sent to ' . $to . ' with message: ' . $message);
    }

    public function sendTelegram()
    {
        Log::info('Telegram notification sent');
    }

    public function getUsersToNotify($listing, $key)
    {
        $entity = $listing->entity;

        if (!$entity) {
            Log::info('No entity found for listing/lead/event');
            return [];
        }

        $users = [];
        if ($entity->notifications && count($entity->notifications) > 0) {
            foreach ($entity->notifications as $notification) {
                if ($notification['title'] === $key) {
                    $usersFromDB = User::whereIn('id', $notification['other_users'] ?? [])->get()->toArray() ?? [];
                    foreach ($usersFromDB as $user) {
                        $users[] = User::find($user['id']);
                    }
                    if ($notification['notify_agent']) {
                        $users[] = $listing->user;
                    }
                }
            }
        } else {
            Log::info('No notifications configured for entity: ' . ($entity->name ?? $entity->id));
        }

        return $users ? array_unique($users, SORT_REGULAR) : [];
    }

    public function sendLeadCreatedNotification($lead)
    {
        if (!$lead) {
            Log::error('Lead not found for notification');
            return;
        }
        $users = $this->getUsersToNotify($lead, "Lead");
        if (!$users || count($users) === 0) {
            Log::info('No users to notify for lead ID: ' . $lead->id);
            return;
        }

        $lead->load(['source:id,name', 'status:id,name']);

        foreach ($users as $user) {
            $message = view('mails.lead_created_mail')
                ->with('userName', $user->name)
                ->with('load', $lead)
                ->with('buttonLink', env('FRONT_END_URL') . '/leads/' . $lead->uuid)
                ->with('buttonText', 'View');
            $this->sendEmail(
                $user->email,
                'A new lead has been added',
                $message,
                null
            );
        }
    }

    public function sendEventCreatedNotification($event)
    {
        if (!$event) {
            Log::error('Event not found for notification');
            return;
        }
        $users = $this->getUsersToNotify($event, "Event");
        if (!$users || count($users) === 0) {
            Log::info('No users to notify for Event ID: ' . $event->id);
            return;
        }

        foreach ($users as $user) {
            $message = view('mails.event_created_mail')
                ->with('userName', $user->name)
                ->with('event', $event)
                ->with('buttonText', 'View');
            $this->sendEmail(
                $user->email,
                $event->title,
                $message,
                null
            );
        }
    }
}
