<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentUnavailable;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\SubscriptionService;

class CheckoutService
{
    public function __construct(private EnrollmentService $enrollments) {}

    public function gateway(): PaymentGateway
    {
        $driver = config('services.hesabpay.driver');

        if ($driver === 'fake' && app()->environment('production')) {
            throw new PaymentUnavailable('Payments are still in demo mode. Choose "sandbox" or "live".');
        }
        if ($driver !== 'fake' && blank(config('services.hesabpay.api_key'))) {
            throw new PaymentUnavailable('The HesabPay API key is missing.');
        }

        return $driver === 'fake' ? app(FakeGateway::class) : app(HesabPayGateway::class);
    }

    /**
     * Ask the gateway for the page where the learner pays. If it cannot give one (wrong key, HesabPay down,
     * no answer), the order is closed as failed and the learner gets a plain message instead of an error page.
     */
    public function open(Order $order): string
    {
        try {
            return $this->gateway()->createCheckout($order);
        } catch (PaymentUnavailable $e) {
            throw $e;
        } catch (\Throwable $e) {
            $order->forceFill(['status' => OrderStatus::Failed, 'failure_reason' => mb_substr($e->getMessage(), 0, 190)])->save();
            throw new PaymentUnavailable('HesabPay did not accept the request: '.mb_substr($e->getMessage(), 0, 300), previous: $e);
        }
    }

    /**
     * Start buying a course. Returns a URL to redirect to.
     */
    public function start(User $user, Course $course, ?Coupon $coupon = null): string
    {
        if ($user->isEnrolledIn($course)) {
            return route('courses.show', $course);
        }

        // Zirak Plus subscribers open any published course without paying again.
        if (! $course->is_free && $user->hasActivePlan()) {
            app(SubscriptionService::class)->useFor($user, $course);

            return route('courses.show', $course);
        }

        if ($course->is_free) {
            $this->enrollments->enroll($user, $course, 'free');

            return route('courses.show', $course);
        }

        $gateway = $this->gateway();
        $subtotal = $course->price_afn;
        $discount = $coupon?->discountFor($subtotal) ?? 0;

        $order = Order::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'coupon_id' => $coupon?->id,
            'status' => OrderStatus::Pending,
            'gateway' => $discount >= $subtotal ? 'coupon' : $gateway->key(),
            'currency' => $gateway->currency(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ]);

        if ($order->total === 0) {
            $this->enrollments->markPaid($order);

            return route('courses.show', $course);
        }

        return $this->open($order);
    }
}
