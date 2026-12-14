<?php

namespace Tests\Feature;

use App\Models\CreditRequest;
use App\Models\CreditTransaction;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\SkillListing;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditSystemTest extends TestCase
{
    use RefreshDatabase;

    private function activeExchange(User $teacher, User $learner): Exchange
    {
        $listing = SkillListing::factory()->for($teacher)->create();

        return Exchange::factory()->active()->create([
            'listing_id' => $listing->id,
            'requester_id' => $learner->id,
            'recipient_id' => $teacher->id,
        ]);
    }

    private function schedule(Exchange $exchange, User $learner): ExchangeSession
    {
        $this->actingAs($learner)->post(route('sessions.store', $exchange), [
            'skill_id' => $exchange->listing->skill_id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'duration_minutes' => 60,
        ])->assertSessionHasNoErrors();

        return $exchange->sessions()->firstOrFail();
    }

    private function completeAndClaim(ExchangeSession $session, User $teacher): CreditRequest
    {
        $this->actingAs($teacher)->patch(route('sessions.accept', $session))->assertRedirect();
        $this->travelTo($session->scheduled_at->copy()->addMinute());
        $this->actingAs($teacher)->patch(route('sessions.complete', $session))->assertRedirect();
        $this->actingAs($teacher)->post(route('sessions.credits.store', $session))->assertSessionHasNoErrors();

        return CreditRequest::where('exchange_session_id', $session->id)->firstOrFail();
    }

    public function test_learning_requires_credit_and_cancellation_refunds_it(): void
    {
        $teacher = User::factory()->create();
        $learner = User::factory()->create();
        $exchange = $this->activeExchange($teacher, $learner);
        $payload = [
            'skill_id' => $exchange->listing->skill_id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'duration_minutes' => 60,
        ];

        $this->actingAs($learner)->post(route('sessions.store', $exchange), $payload)
            ->assertSessionHasErrors('credits');
        $this->assertSame(0, app(CreditService::class)->balance($learner));
        $this->assertDatabaseCount('exchange_sessions', 0);

        app(CreditService::class)->grantSignupBonus($learner);
        $session = $this->schedule($exchange, $learner);
        $this->assertSame(0, app(CreditService::class)->balance($learner));
        $this->actingAs($learner)->get(route('sessions.index'))->assertOk()->assertSee('Your credits');
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $learner->id,
            'entry_kind' => 'transaction',
            'exchange_session_id' => $session->id,
            'amount' => -1,
            'type' => CreditTransaction::LEARNING_CHARGE,
        ]);

        $this->actingAs($learner)->patch(route('sessions.cancel', $session))->assertRedirect();
        $this->assertSame(1, app(CreditService::class)->balance($learner));
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $learner->id,
            'entry_kind' => 'transaction',
            'exchange_session_id' => $session->id,
            'amount' => 1,
            'type' => CreditTransaction::LEARNING_REFUND,
        ]);
    }

    public function test_cancelling_an_exchange_refunds_its_scheduled_learning_session(): void
    {
        $teacher = User::factory()->create();
        $learner = User::factory()->create();
        app(CreditService::class)->grantSignupBonus($learner);
        $exchange = $this->activeExchange($teacher, $learner);
        $session = $this->schedule($exchange, $learner);

        $this->actingAs($learner)->patch(route('exchanges.cancel', $exchange))->assertRedirect();

        $this->assertSame(ExchangeSession::CANCELLED, $session->fresh()->status);
        $this->assertSame(1, app(CreditService::class)->balance($learner));
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $learner->id,
            'entry_kind' => 'transaction',
            'exchange_session_id' => $session->id,
            'type' => CreditTransaction::LEARNING_REFUND,
        ]);
    }

    public function test_pending_teaching_credit_can_be_spent_and_approval_preserves_balance(): void
    {
        $teacher = User::factory()->create();
        $learner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        app(CreditService::class)->grantSignupBonus($learner);

        $session = $this->schedule($this->activeExchange($teacher, $learner), $learner);
        $creditRequest = $this->completeAndClaim($session, $teacher);
        $this->assertSame(1, app(CreditService::class)->balance($teacher));
        $this->actingAs($admin)->get(route('admin.credits.index'))
            ->assertOk()
            ->assertSee($teacher->email)
            ->assertSee('data-current-page="1"', false)
            ->assertSee('data-credit-request-id="'.$creditRequest->id.'"', false)
            ->assertSee('Approve +1 credit');

        $otherTeacher = User::factory()->create();
        $learningSession = $this->schedule($this->activeExchange($otherTeacher, $teacher), $teacher, 'learning');
        $this->assertSame(0, app(CreditService::class)->balance($teacher));
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $teacher->id,
            'entry_kind' => 'transaction',
            'exchange_session_id' => $learningSession->id,
            'type' => CreditTransaction::LEARNING_CHARGE,
        ]);

        $this->actingAs($admin)->patch(route('admin.credits.update', $creditRequest), [
            'decision' => CreditRequest::APPROVED,
        ])->assertRedirect();

        $this->assertSame(0, app(CreditService::class)->balance($teacher));
        $this->assertSame(CreditRequest::APPROVED, $creditRequest->fresh()->status);
    }

    public function test_rejecting_a_spent_pending_credit_creates_debt_and_blocks_learning(): void
    {
        $teacher = User::factory()->create();
        $learner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        app(CreditService::class)->grantSignupBonus($learner);

        $session = $this->schedule($this->activeExchange($teacher, $learner), $learner);
        $creditRequest = $this->completeAndClaim($session, $teacher);
        $this->schedule($this->activeExchange(User::factory()->create(), $teacher), $teacher);
        $this->assertSame(0, app(CreditService::class)->balance($teacher));

        $this->actingAs($admin)->patch(route('admin.credits.update', $creditRequest), [
            'decision' => CreditRequest::REJECTED,
            'review_note' => 'Session could not be verified.',
        ])->assertRedirect();

        $this->assertSame(-1, app(CreditService::class)->balance($teacher));
        $blockedExchange = $this->activeExchange(User::factory()->create(), $teacher);
        $this->actingAs($teacher)->post(route('sessions.store', $blockedExchange), [
            'skill_id' => $blockedExchange->listing->skill_id,
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
            'duration_minutes' => 60,
        ])->assertSessionHasErrors('credits');
    }
}
