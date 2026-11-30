<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\OtpVerificationNotification;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    /**
     * Generate a 4-digit OTP, store it for the user, and send notification.
     *
     * @param  \App\Models\User  $user
     * @return void
     */
    public static function generateAndSendOtp(User $user): void
    {
        $plainOtp = random_int(1000, 9999);
        
        $user->update([
            'otp_code' => Hash::make((string) $plainOtp),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $user->notify(new OtpVerificationNotification($plainOtp));
    }
}
