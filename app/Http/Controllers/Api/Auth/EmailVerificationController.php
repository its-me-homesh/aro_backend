<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Notifications\EmailVerificationNotification;
class EmailVerificationController extends Controller
{
    public function resendByEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return $this->sendException(message:'User not found', status:Response::HTTP_NOT_FOUND);
        }

        if ($user->hasVerifiedEmail()) {

            return $this->sendSuccessResponse(message:'Your email is already verified. You can log in directly.');
        }
        $user->notify(new EmailVerificationNotification($user));

        return $this->sendSuccessResponse(message:'Verification link sent!');
    }
}
