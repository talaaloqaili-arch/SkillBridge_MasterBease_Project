<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\Exchange;
use App\Services\ExchangeService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        $received = $me->reviewsReceived()->with(['reviewer', 'exchange.listing'])
            ->latest()->paginate(10, ['*'], 'received_page')->withQueryString();
        $written = $me->reviewsWritten()->with(['reviewee', 'exchange.listing'])
            ->latest()->paginate(10, ['*'], 'written_page')->withQueryString();
        $toReview = $me->exchanges()->where('status', Exchange::COMPLETED)
            ->whereDoesntHave('reviews', fn ($q) => $q->where('reviewer_id', $me->id))
            ->with(['listing', 'requester', 'recipient'])
            ->latest('updated_at')->paginate(10, ['*'], 'to_review_page')->withQueryString();

        return view('dashboard.reviews', [
            'received' => $received,
            'written' => $written,
            'toReview' => $toReview,
            'average' => $me->averageRating(),
        ]);
    }

    public function store(ReviewRequest $request, Exchange $exchange, ExchangeService $exchanges)
    {
        $exchanges->review($exchange, $request->user(), $request->validated());

        return back()->with('success', 'Thanks! Your review has been published.');
    }
}
