<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\TicketGenerationService;

class TicketDownloadController extends Controller
{
    /** Protected by the "signed" middleware (link is emailed to the customer). */
    public function download(string $booking, TicketGenerationService $tickets)
    {
        $b = Booking::where('reference', $booking)->where('status', 'approved')->firstOrFail();

        return response($tickets->pdf($b), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tickets-'.$b->reference.'.pdf"',
        ]);
    }
}
