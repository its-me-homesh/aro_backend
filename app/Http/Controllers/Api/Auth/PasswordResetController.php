<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Lang; // Add at the top
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use App\Http\Requests\Auth\PasswordResetRequest;
use App\Notifications\PasswordResetSuccessNotification;
class PasswordResetController extends Controller
{
    // Send reset link to email
    public function sendResetLinkEmail(Request $request)
    {
        try{
            $request->validate(['email' => 'required|email']);

            $status = Password::sendResetLink($request->only('email'));

            if ($status === Password::RESET_LINK_SENT) {
                return $this->sendSuccessResponse('Success','If the email you provided is registered, a password reset link has been sent.');
            }
        
            // Handle specific error statuses
            $errorMessage = match ($status) {
                Password::INVALID_USER => 'No user found with that email address.',
                Password::RESET_THROTTLED => 'Too many reset attempts. Please wait before trying again.',
                default => 'Unable to process your password reset request. Please try again later.',
            };
            $statusCode = $status === Password::RESET_THROTTLED ? 429 : 422;
            
            return $this->sendException(status:$statusCode, message: $errorMessage, sendMessage:false);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    
    public function reset(PasswordResetRequest $request)
    {
        try{
            $requestData = $request->validated();
            
            $status = Password::broker('users')->reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user) use ($request) {
                    $user->forceFill([
                        'password' => Hash::make($request->password),
                        'remember_token' => Str::random(60),
                    ])->save();

                    event(new \Illuminate\Auth\Events\PasswordReset($user));
                    $user->notify(new PasswordResetSuccessNotification($user->name));
                }
            );

            if ($status !== Password::PASSWORD_RESET) {
                $message = match ($status) {
                    Password::INVALID_TOKEN => 'The password reset link is invalid or has expired. Please request a new one.',
                    Password::INVALID_USER => 'No account found with the provided email address.',
                    default => trans($status),
                };
            
                return $this->sendException(message: $message, sendMessage: false);
            }
            
            return $this->sendSuccessResponse('Success', 'Your password has been reset successfully.');        
        
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
