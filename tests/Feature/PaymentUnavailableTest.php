<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** A payment that cannot be started must never show an error page: the learner is told, and nothing is charged. */
class PaymentUnavailableTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $paid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        $this->student = User::factory()->create(['locale' => 'en']);
        $this->paid = Course::published()->where('is_free', false)->firstOrFail();
    }

    public function test_opening_the_subscribe_address_directly_goes_to_a_real_page(): void
    {
        $this->get('/plans/subscribe')->assertRedirect(route('plans'));
        $this->actingAs($this->student)->get('/plans/subscribe')->assertRedirect(route('subscription'));
    }

    public function test_demo_mode_on_the_live_site_gives_a_message_not_an_error(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class); // the form token is only skipped in the testing environment
        config(['services.hesabpay.driver' => 'fake']);

        $this->actingAs($this->student)->from('/subscription')->post(route('plans.subscribe'))
            ->assertRedirect('/subscription')->assertSessionHas('error', __('app.pay.unavailable'));
        $this->from(route('courses.join', $this->paid))->post(route('courses.purchase', $this->paid))
            ->assertRedirect(route('courses.join', $this->paid))->assertSessionHas('error');
        $this->assertSame(0, Order::count()); // no half-made orders
        $this->app['env'] = 'testing';
        $this->get('/subscription')->assertOk();
    }

    public function test_a_missing_key_tells_the_admin_what_to_fix(): void
    {
        config(['services.hesabpay.driver' => 'live', 'services.hesabpay.api_key' => null]);

        $this->actingAs($this->student)->from('/subscription')->post(route('plans.subscribe'))
            ->assertRedirect('/subscription')->assertSessionHas('error', __('app.pay.unavailable'));

        $admin = User::factory()->create(['role' => 'admin', 'locale' => 'en']);
        $this->actingAs($admin)->from('/subscription')->post(route('plans.subscribe'))->assertRedirect('/subscription')
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'API key is missing') && str_contains($message, 'Settings'));
    }

    public function test_hesabpay_refusing_or_not_answering_closes_the_order_and_tells_the_learner(): void
    {
        config(['services.hesabpay.driver' => 'sandbox', 'services.hesabpay.api_key' => 'wrong-key']);
        Http::fake(['*' => Http::response(['message' => 'Invalid API key'], 401)]);

        $this->actingAs($this->student)->from('/subscription')->post(route('plans.subscribe'), ['course' => $this->paid->slug])
            ->assertRedirect('/subscription')->assertSessionHas('error', __('app.pay.unavailable'));
        $order = Order::firstOrFail();
        $this->assertSame(OrderStatus::Failed, $order->status);
        $this->assertStringContainsString('401', $order->failure_reason);
        $this->assertFalse($this->student->fresh()->hasActivePlan());

        // The page they return to shows the message in their language.
        foreach (['prs', 'ps', 'en'] as $lang) {
            $this->withSession(['error' => __('app.pay.unavailable', [], $lang)])->get('/subscription?lang='.$lang)->assertOk()->assertSee(__('app.pay.unavailable', [], $lang));
        }

        Http::fake(fn () => throw new ConnectionException('timed out'));
        $this->from(route('courses.join', $this->paid))->post(route('courses.purchase', $this->paid))
            ->assertRedirect(route('courses.join', $this->paid))->assertSessionHas('error');
        $this->assertSame(2, Order::where('status', OrderStatus::Failed)->count());
    }
}
