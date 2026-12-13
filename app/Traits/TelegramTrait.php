<?php

namespace App\Traits;

use anlutro\LaravelSettings\Facades\Setting;
use App\Models\Entity;
use Telegram\Bot\Api;

trait TelegramTrait
{
    /**
     * Send a message via Telegram.
     *
     * @param  int  $entityId
     * @param  string  $chatId
     * @param  string  $message
     * @param  string  $parseMode
     * @param  string|null  $buttonText
     * @param  string|null  $buttonLink
     * @return void
     */
    public function sendMessage(
        $entityId,
        $chatId,
        $message,
        $parseMode = 'text',
        $buttonText = null,
        $buttonLink = null
    ) {
        $token = $this->getTelegramTokenForEntity($entityId);
        
        if (!$token) {
            throw new \Exception("Telegram token not found for the given entity.");
        }

        $telegram = new Api($token);

        $params = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => ucfirst($parseMode),
        ];

        if ($buttonText && $buttonLink) {
            $params['reply_markup'] = json_encode([
                'inline_keyboard' => [
                    [
                        [
                            'text' => $buttonText,
                            'url' => $buttonLink,
                        ]
                    ]
                ]
            ]);
        }

        $telegram->sendMessage($params);
    }

    /**
     * Retrieve the Telegram token for a given entity ID.
     *
     * @param  int  $entityId
     * @return string|null
     */
    protected function getTelegramTokenForEntity($entityId)
    {
        $entity =  Entity::where('id', $entityId)->where('active', true)->first();
        $token = '';
        if ($entity) {
            $settings = Setting::get($entity->uuid);
            $token = $settings['telegram_token'] ?? "Not found";
        }

        return $token;
    }

    public function sendExceptionMessage($error)
    {
        try {
            $errorMessage = "⚠️<b> An error occurred in " . env('APP_NAME') . "</b>";
            $chatId = env('TELEGRAM_ERROR_GROUP_ID') ?? null; // Replace with the actual chat ID
            $errorMessage .= "\n\n\n<b>Error: </b>" . $error['error'];
            $errorMessage .= "\n\n<b>Line: </b>" . $error['line'];
            $errorMessage .= "\n\n<b>File: </b>" . $error['file'];
            $loggedInUser = auth()->user()->name ?? null;
            if ($loggedInUser) {
                $errorMessage .= "\n\n<b>Logged In User: </b>" . $loggedInUser;
            }

            $token = env('TELEGRAM_DEBUGGER_BOT_TOKEN') ?? null;
            $telegram = new Api($token);
            if ($chatId && $token) {
                $params = [
                    'chat_id' => $chatId,
                    'text' => $errorMessage,
                    'parse_mode' => "Html",
                ];
                $telegram->sendMessage($params);
                // $telegram->sendMessage([
                //     'chat_id' => $chatId,
                //     'text' => $message,
                //     'parse_mode' => "Html",
                // ]);
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            $line = $e->getLine();
            $file = $e->getFile();
            info('Telegram Error:');
            info($error);
            info($line);
            info($file);
        }
    }
}
