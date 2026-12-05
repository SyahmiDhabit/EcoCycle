<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\MarketplaceReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(): View
    {
        $companies = User::query()
            ->withAvg(['marketplaceReviews as buyer_rating' => fn (Builder $query): Builder => $query->fromItemBuyers()], 'rating')
            ->withCount(['marketplaceReviews as buyer_review_count' => fn (Builder $query): Builder => $query->fromItemBuyers()]);

        return $this->render([
            'company' => null,
            'companies' => (clone $companies)->orderBy('business_name')->orderBy('id')->paginate(15),
            'ranking' => (clone $companies)->whereHas('marketplaceReviews', fn (Builder $query): Builder => $query->fromItemBuyers())
                ->orderByDesc('buyer_rating')->orderByDesc('buyer_review_count')->orderBy('id')->limit(5)->get(),
        ]);
    }

    public function show(User $company): View
    {

        return $this->render([
            'company' => $company,
            'reviews' => MarketplaceReview::query()->fromItemBuyers()->where('seller_business_id', $company->id)
                ->with(['reviewer', 'item', 'exchange'])->latest()->orderByDesc('id')->paginate(12),
        ]);
    }

    public function updateFeedback(Request $request, User $company, MarketplaceReview $review): RedirectResponse
    {
        abort_unless((int) $review->seller_business_id === (int) $company->id, 404);

        $validated = $request->validateWithBag('feedback_'.$review->id, [
            'comment' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $review->update(['comment' => $validated['comment']]);

        return back()->with('status', 'Feedback updated.');
    }

    public function removeFeedback(User $company, MarketplaceReview $review): RedirectResponse
    {
        abort_unless((int) $review->seller_business_id === (int) $company->id, 404);

        $review->update(['comment' => '']);

        return redirect()->route('admin.reviews.show', $company)
            ->with('status', 'Feedback removed. The star rating was retained.');
    }

    /** @param array<string, mixed> $data */
    private function render(array $data): View
    {
        return view('admin.reviews', [
            ...$data,
            'notifications' => AdminNotification::query()->latest()->take(10)->get(),
            'unreadNotificationsCount' => AdminNotification::query()->where('is_read', false)->count(),
        ]);
    }
}
