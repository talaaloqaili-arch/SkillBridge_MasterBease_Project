<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\SessionRequest;
use App\Models\CreditRequest;
use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Services\CreditService;
use App\Services\ExchangeService;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function __construct(private ExchangeService $exchanges, private CreditService $credits) {}

    public function index(Request $request)
    {
        $ids = $request->user()->exchanges()->select('exchanges.id');
        $with = ['exchange.requester', 'exchange.recipient', 'exchange.listing', 'skill', 'teacher', 'creditRequest'];

        $upcoming = ExchangeSession::whereIn('exchange_id', $ids)
            ->whereIn('status', [ExchangeSession::PENDING, ExchangeSession::ACCEPTED])
            ->where('scheduled_at', '>=', now())->with($with)->orderBy('scheduled_at')
            ->paginate(10, ['*'], 'upcoming_page')->withQueryString();
        $past = ExchangeSession::whereIn('exchange_id', $ids)
            ->where(fn ($q) => $q->whereNotIn('status', [ExchangeSession::PENDING, ExchangeSession::ACCEPTED])
                ->orWhere('scheduled_at', '<', now()))
            ->with($with)->latest('scheduled_at')->paginate(20, ['*'], 'past_page')->withQueryString();
        $activeExchanges = $request->user()->exchanges()->where('status', Exchange::ACTIVE)
            ->with(['listing.skill', 'offeredSkill', 'requester', 'recipient'])
            ->latest('started_at')->paginate(10, ['*'], 'exchange_page')->withQueryString();

        return view('dashboard.sessions', [
            'upcoming' => $upcoming,
            'past' => $past,
            'activeExchanges' => $activeExchanges,
            'creditBalance' => $this->credits->balance($request->user()),
            'pendingCreditRequests' => $request->user()->creditRequests()
                ->where('status', CreditRequest::PENDING)->count(),
        ]);
    }

    public function store(SessionRequest $request, Exchange $exchange)
    {
        $this->authorize('schedule', $exchange);
        $this->exchanges->requestSession($exchange, $request->user(), $request->validated());

        return redirect()->to(route('exchanges.show', $exchange).'#sessions')->with('success', 'Session request sent to the skill provider.');
    }

    public function update(SessionRequest $request, ExchangeSession $session)
    {
        $this->authorize('edit', $session);
        $this->exchanges->updateSession($session, $request->user(), $request->validated());

        return redirect()->to(route('exchanges.show', $session->exchange_id).'#sessions')->with('success', 'Session request updated.');
    }

    public function accept(Request $request, ExchangeSession $session)
    {
        $this->authorize('respond', $session);
        $this->exchanges->acceptSession($session, $request->user());

        return back()->with('success', 'Session request accepted.');
    }

    public function reject(Request $request, ExchangeSession $session)
    {
        $this->authorize('respond', $session);
        $this->exchanges->rejectSession($session, $request->user());

        return back()->with('success', 'Session request declined.');
    }

    public function cancel(Request $request, ExchangeSession $session)
    {
        $this->authorize('cancel', $session);
        $this->exchanges->cancelSession($session, $request->user());

        return back()->with('success', 'Session cancelled.');
    }

    public function complete(Request $request, ExchangeSession $session)
    {
        $this->authorize('complete', $session);
        $this->exchanges->completeSession($session, $request->user());

        return back()->with('success', 'Session marked as completed.');
    }
}
