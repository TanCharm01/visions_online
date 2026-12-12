<?php

namespace App\Auth;

use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A customer deletes their account. Their personal details are wiped from the account,
 * from their past bookings and from any stylist application. Bookings themselves stay
 * (amounts, dates and services are the stylist's and the platform's accounting
 * records) but no longer say who the client was. Reviews stay, signed "Former client".
 */
class AccountDeletion
{
    public const NAME = 'Former client';

    public function __construct(private UserSessions $sessions) {}

    /** Why the account can't be deleted yet, or null if it can. */
    public function blocker(User $user): ?string
    {
        if (! $user->isCustomer()) {
            return 'Stylist and admin accounts are closed by the Visions team. Please contact us.';
        }
        if ($user->bookings()->upcoming()->exists()) {
            return 'You have upcoming appointments. Cancel them first, then delete your account.';
        }

        return null;
    }

    public function delete(User $user): void
    {
        $disk = Storage::disk(config('visions.uploads.disk'));
        $placeholder = 'deleted-'.$user->id.'-'.Str::lower(Str::random(8)).'@deleted.invalid';

        DB::transaction(function () use ($user, $disk, $placeholder) {
            $user->bookings()->each(fn ($booking) => $booking->forceFill([
                'contact_name' => self::NAME,
                'contact_email' => $placeholder,
                'contact_phone' => '',
                'address_line' => null,
                'access_notes' => null,
            ])->save());

            foreach ($user->stylistApplications()->with('photos')->get() as $application) {
                foreach ($application->photos as $photo) {
                    $disk->delete($photo->path);
                }
                $application->photos()->delete();
                $application->delete();
            }

            $user->forceFill([
                'name' => self::NAME,
                'email' => $placeholder,
                'phone' => null,
                'saved_address' => null,
                'password' => Hash::make(Str::random(64)), // nobody can sign in to it again
                'remember_token' => null,
                'email_verified_at' => null,
            ])->save();
        });

        SecurityLog::record('account_deleted', 'success', ['user_id' => $user->id]);
        $this->sessions->endAll($user);
    }
}
