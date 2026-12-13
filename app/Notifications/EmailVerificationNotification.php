<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class EmailVerificationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrlData = $this->verificationUrl($notifiable);
        $expire = Config::get("auth.passwords.".Config::get('auth.defaults.passwords').".expire");
        
        $userName = $notifiable->first_name ?? 'User';
        $message = view('mails.registration_mail')
            ->with('userName', $userName)
            ->with('expire', $expire)
            ->with('buttonLink', $verificationUrlData['frontend_url'])
            ->with('buttonText', 'Verify Email');

        return (new MailMessage)
            ->subject('Please Verify Your Email Address')
            ->view('mails.common_mail', [
                'messageBody' => $message,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
    
    /**
     * Generate verification URL for both backend and frontend
     */
    protected function verificationUrl($notifiable)
    {
        try {
            $expires = Carbon::now()->addMinutes(60);
            $userId = $notifiable->getKey();
            $hash = sha1($notifiable->getEmailForVerification());

            // Generate the backend temporary signed URL
            $backendUrl = URL::temporarySignedRoute(
                'api.verification.verify',
                $expires,
                [
                    'id' => $userId,
                    'hash' => $hash,
                ]
            );


            // Parse the URL more carefully
            $parsedUrl = parse_url($backendUrl);
            $queryParams = [];

            if (isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);

            }

            // Alternative approach: Extract parameters directly from URL components
            if (empty($queryParams) || !isset($queryParams['expires'], $queryParams['signature'])) {
                // Fallback: manually extract from URL string
                preg_match('/expires=(\d+)/', $backendUrl, $expiresMatch);
                preg_match('/signature=([^&]+)/', $backendUrl, $signatureMatch);
                
                if (isset($expiresMatch[1], $signatureMatch[1])) {
                    $queryParams = [
                        'id' => $userId,
                        'hash' => $hash,
                        'expires' => $expiresMatch[1],
                        'signature' => $signatureMatch[1],
                    ];
                }
            }

            // Validate all required parameters are present
            if (!isset($queryParams['expires'], $queryParams['signature'])) {
                throw new \Exception('Unable to extract expires or signature from verification URL: ' . $backendUrl);
            }

            // Ensure ID and hash are set (they should be from our route parameters)
            $queryParams['id'] = $queryParams['id'] ?? $userId;
            $queryParams['hash'] = $queryParams['hash'] ?? $hash;

            // Build frontend URL with query params
            $frontendUrl = rtrim(config('app.frontend_url'), '/') . '/verify-email?' . http_build_query([
                'id' => $queryParams['id'],
                'hash' => $queryParams['hash'],
                'expires' => $queryParams['expires'],
                'signature' => $queryParams['signature'],
            ]);

            return [
                'backend_url' => $backendUrl,
                'frontend_url' => $frontendUrl,
                'parameters' => $queryParams,
            ];

        } catch (\Exception $e) {
            Log::error('Error generating verification URL: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Alternative simpler approach - build URL manually
     */
    protected function verificationUrlSimple($notifiable)
    {
        $expires = Carbon::now()->addMinutes(60)->timestamp;
        $userId = $notifiable->getKey();
        $hash = sha1($notifiable->getEmailForVerification());
        
        // Create the payload for signing
        $payload = [
            'id' => $userId,
            'hash' => $hash,
            'expires' => $expires,
        ];
        
        // Generate signature manually (Laravel's way)
        $key = config('app.key');
        $signature = hash_hmac('sha256', 
            base64_encode(json_encode($payload)), 
            $key
        );
        
        // Build frontend URL
        $frontendUrl = rtrim(config('app.frontend_url'), '/') . '/verify-email?' . http_build_query([
            'id' => $userId,
            'hash' => $hash,
            'expires' => $expires,
            'signature' => $signature,
        ]);
        
        return [
            'frontend_url' => $frontendUrl,
            'parameters' => array_merge($payload, ['signature' => $signature]),
        ];
    }
}