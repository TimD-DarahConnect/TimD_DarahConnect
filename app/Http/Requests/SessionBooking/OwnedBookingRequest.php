<?php

namespace App\Http\Requests\SessionBooking;

use App\Models\DonorBooking;
use Illuminate\Foundation\Http\FormRequest;

abstract class OwnedBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var DonorBooking|null $booking */
        $booking = $this->route('booking');

        return $user !== null
            && $booking !== null
            && $user->isDonor()
            && (int) $booking->donor_id === (int) $user->id;
    }
}
