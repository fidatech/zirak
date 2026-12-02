<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * The payment could not be started: HesabPay is not set up, refused the request, or did not answer.
 * Nothing was charged. The learner goes back to where they were with a plain message; the real reason
 * is logged, and shown only to an admin.
 */
class PaymentUnavailable extends RuntimeException
{
    public function report(): void
    {
        Log::error('Payment could not be started: '.$this->getMessage());
    }

    public function render(Request $request): RedirectResponse
    {
        $message = __('app.pay.unavailable');
        if ($request->user()?->isAdmin()) {
            $message .= ' [Admin: '.$this->getMessage().' Check Admin → Settings → Payments.]';
        }

        // Back to the page with the button they pressed (their subscription page if we cannot tell).
        return redirect()->to(url()->previous(route('subscription')))->with('error', $message);
    }
}
