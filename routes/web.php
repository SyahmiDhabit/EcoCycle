<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminInventoryController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BusinessApplicationController;
use App\Http\Controllers\BusinessDashboardController;
use App\Http\Controllers\BusinessNotificationController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\BusinessSubscriptionController;
use App\Http\Controllers\EcoCycleHelperController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MyListingController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StripePaymentController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WastageMonitoringController;
use App\Models\MarketplaceListing;
use App\Models\User;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

Route::get('/', function (): View {
    $marketplacePreview = Schema::connection(config('database.default'))->hasTable('item') ? MarketplaceListing::query()
        ->visibleInMarketplace()
        ->where('quantity', '>', 0)
        ->whereHas('business', fn ($query) => $query->where('account_status', 'approved'))
        ->latest()->orderByDesc('id')->get() : collect();

    $mapStates = ['Johor', 'Kedah', 'Kelantan', 'Kuala Lumpur', 'Labuan', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Penang', 'Perak', 'Perlis', 'Putrajaya', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu'];
    $stateNames = array_combine(array_map('strtolower', $mapStates), $mapStates);
    $stateNames += [
        'malacca' => 'Melaka',
        'pulau pinang' => 'Penang',
        'w.p. kuala lumpur' => 'Kuala Lumpur',
        'w.p. labuan' => 'Labuan',
        'w.p. putrajaya' => 'Putrajaya',
    ];
    $mapBusinesses = array_fill_keys($mapStates, []);

    $registeredBusinesses = Schema::connection(config('database.default'))->hasTable('business') ? User::query()
        ->where('account_status', 'approved')
        ->whereNotNull('business_name')
        ->where('business_name', '!=', '')
        ->whereNotNull('state')
        ->where('state', '!=', '')
        ->orderBy('business_name')
        ->get(['business_name', 'city', 'industry', 'state']) : collect();

    foreach ($registeredBusinesses as $business) {
        $state = $stateNames[strtolower(trim($business->state))] ?? null;

        if ($state !== null) {
            $mapBusinesses[$state][] = $business;
        }
    }

    return view('main.mainpage', compact('marketplacePreview', 'mapBusinesses'));
})->name('home');

// Stripe Webhook Endpoint (CSRF-exempt; verified strictly via Stripe-Signature HMAC-SHA256)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])->name('webhooks.stripe');

// Business Pending Approval & Application Management (Accessible to unapproved business)
Route::redirect('/business/verification', '/business/pending-approval');
Route::middleware('auth')->group(function () {
    Route::get('/business/pending-approval', [BusinessApplicationController::class, 'pending'])->name('business.pending');
    Route::get('/business/application', [BusinessApplicationController::class, 'show'])->name('business.application');
    Route::post('/business/application', [BusinessApplicationController::class, 'update'])->name('business.application.update');
    Route::delete('/business/application', [BusinessApplicationController::class, 'destroy'])->name('business.application.destroy');
    Route::get('/business/application/documents/{document}', [BusinessApplicationController::class, 'document'])->name('business.application.document');
    Route::post('/business/resubmit', [BusinessApplicationController::class, 'resubmit'])->name('business.resubmit');
});

// Protected Business Workspace & Dashboard (Strictly requires administrator approval)
Route::middleware(['auth', 'business.approved'])->group(function () {
    Route::get('/business', BusinessDashboardController::class)->name('business.dashboard');
    Route::get('/business/subscription', [BusinessSubscriptionController::class, 'index'])->name('business.subscription.index');
    Route::post('/business/subscription/{plan}/checkout', [BusinessSubscriptionController::class, 'checkout'])->middleware('throttle:5,1')->name('business.subscription.checkout');
    Route::get('/business/subscription/success', [BusinessSubscriptionController::class, 'success'])->name('business.subscription.success');
    Route::get('/business/subscription/payments/{payment}/receipt', [BusinessSubscriptionController::class, 'receipt'])->name('business.subscription.receipt');
    Route::get('/business/directory/{company}', [BusinessDashboardController::class, 'show'])->name('business.directory.show');
    Route::get('/business/marketplace', [MarketplaceController::class, 'index'])->name('business.marketplace');
    Route::get('/business/marketplace/{listing}/seller-reviews', [MarketplaceController::class, 'sellerReviews'])->name('business.marketplace.seller-reviews');
    Route::post('/business/marketplace', [MarketplaceController::class, 'store'])->name('business.marketplace.store');
    Route::post('/business/marketplace/{listing}/exchange', [TransactionController::class, 'store'])->name('business.marketplace.exchange');
    Route::delete('/business/marketplace/{listing}', [MarketplaceController::class, 'destroy'])->name('business.marketplace.destroy');
    Route::get('/business/inventory', [InventoryController::class, 'index'])->name('business.inventory');
    Route::post('/business/inventory/ai-analyze', [InventoryController::class, 'aiAnalyze'])->name('business.inventory.ai-analyze');
    Route::get('/business/inventory/update-details', [InventoryController::class, 'prepare'])->name('business.inventory.prepare');
    Route::post('/business/inventory/update-details/cancel', [InventoryController::class, 'cancelDraft'])->name('business.inventory.draft.cancel');
    Route::post('/business/inventory', [InventoryController::class, 'store'])->name('business.inventory.store');
    Route::get('/business/inventory/{item}/edit', [InventoryController::class, 'edit'])->name('business.inventory.edit');
    Route::put('/business/inventory/{item}', [InventoryController::class, 'update'])->name('business.inventory.update');
    Route::post('/business/inventory/{item}/publish', [InventoryController::class, 'publish'])->name('business.inventory.publish');
    Route::post('/business/inventory/{item}/adjust', [InventoryController::class, 'adjust'])->name('business.inventory.adjust');
    Route::delete('/business/inventory/{item}', [InventoryController::class, 'destroy'])->name('business.inventory.destroy');

    // Waste Monitoring Routes
    Route::get('/business/waste-monitoring', [WastageMonitoringController::class, 'index'])->name('business.waste.index');
    Route::get('/business/waste-monitoring/{record}/report', [WastageMonitoringController::class, 'showReport'])->name('business.waste.report');
    Route::post('/business/waste-monitoring', [WastageMonitoringController::class, 'store'])->name('business.waste.store');
    Route::put('/business/waste-monitoring/{record}', [WastageMonitoringController::class, 'updateStatus'])->name('business.waste.update');
    Route::post('/business/waste-monitoring/from-inventory/{item}', [WastageMonitoringController::class, 'logFromInventory'])->name('business.waste.from-inventory');
    Route::delete('/business/waste-monitoring/{record}', [WastageMonitoringController::class, 'destroy'])->name('business.waste.destroy');

    // Transactions, Stripe Payments & Invoice Management
    Route::get('/business/transactions', [TransactionController::class, 'index'])->name('business.transactions');
    Route::post('/business/transactions/{exchange}/request-payment', [TransactionController::class, 'requestPayment'])->name('business.transactions.request-payment');
    Route::post('/business/transactions/{exchange}/mark-paid', [TransactionController::class, 'markPaid'])->name('business.transactions.mark-paid');

    Route::get('/business/orders', [OrderTrackingController::class, 'index'])->name('business.orders.index');
    Route::get('/business/orders/{exchange}', [OrderTrackingController::class, 'show'])->name('business.orders.show');
    Route::post('/business/orders/{exchange}/status', [OrderTrackingController::class, 'updateStatus'])->name('business.orders.status');
    Route::post('/business/orders/{exchange}/return', [OrderTrackingController::class, 'markReturned'])->name('business.orders.return');
    Route::post('/business/orders/{exchange}/review', [ReviewController::class, 'store'])->name('business.orders.review');

    Route::get('/business/orders/{exchange}/checkout', [StripePaymentController::class, 'review'])->name('business.orders.checkout');
    Route::post('/business/payments/stripe/checkout/{exchange}', [StripePaymentController::class, 'checkout'])->name('business.payments.stripe.checkout');
    Route::get('/business/payments/stripe/success', [StripePaymentController::class, 'success'])->name('business.payments.stripe.success');
    Route::get('/business/payments/stripe/cancel/{exchange}', [StripePaymentController::class, 'cancel'])->name('business.payments.stripe.cancel');
    Route::get('/business/orders/{exchange}/verify-payment', [StripePaymentController::class, 'verifyPayment'])->name('business.orders.verify-payment');

    Route::get('/business/invoices', [InvoiceController::class, 'index'])->name('business.invoices.index');
    Route::get('/business/invoices/{invoice}', [InvoiceController::class, 'show'])->name('business.invoices.show');
    Route::get('/business/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('business.invoices.pdf');

    // Verified Buyer & Seller Reviews
    Route::get('/business/reviews', [ReviewController::class, 'index'])->name('business.reviews.index');

    // My Listings & Reviews
    Route::get('/business/my-listings', [MyListingController::class, 'index'])->name('business.listings');
    Route::post('/business/my-listings/{listing}/status', [MyListingController::class, 'updateStatus'])->name('business.listings.status');
    Route::post('/business/my-listings/{listing}/reviews', [MyListingController::class, 'storeReview'])->name('business.listings.reviews');

    // Reports & Financial Analytics
    Route::get('/business/reports', [ReportController::class, 'index'])->name('business.reports');

    // Business Profile & Account Security
    Route::get('/business/profile', [BusinessProfileController::class, 'show'])->name('business.profile');
    Route::put('/business/profile', [BusinessProfileController::class, 'updateProfile'])->name('business.profile.update');
    Route::put('/business/profile/password', [BusinessProfileController::class, 'updatePassword'])->name('business.profile.password');

    // EcoCycle Helper (AI Chatbot, Material Recommendations & GPS Recycling Centre Locator)
    Route::get('/business/helper', [EcoCycleHelperController::class, 'index'])->name('business.helper');
    Route::post('/business/helper/chat', [EcoCycleHelperController::class, 'chat'])->name('business.helper.chat');
    Route::get('/business/helper/analyze/{item}', [EcoCycleHelperController::class, 'analyzeItem'])->name('business.helper.analyze');
    Route::post('/business/helper/reanalyze/{item}', [EcoCycleHelperController::class, 'reanalyzeItem'])->name('business.helper.reanalyze');
    Route::post('/business/helper/waste-suggestion/{item}', [EcoCycleHelperController::class, 'suggestFromWasteRecords'])->name('business.helper.waste-suggestion');
    Route::post('/business/helper/waste-report/{item}', [EcoCycleHelperController::class, 'saveWasteReport'])->name('business.helper.waste-report.save');
    Route::post('/business/helper/nearby-centres', [EcoCycleHelperController::class, 'nearbyCentres'])->name('business.helper.nearby');

    Route::post('/business/notifications/{notification}/read', [BusinessNotificationController::class, 'markAsRead'])->whereNumber('notification')->name('business.notifications.read');
    Route::post('/business/notifications/mark-read', [BusinessNotificationController::class, 'markAllAsRead'])->name('business.notifications.mark-read');
});
Route::redirect('/admin', '/admin/dashboard')->name('admin.entry');
Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->middleware('auth:admin')->name('admin.dashboard');
Route::get('/admin/inventory', [AdminInventoryController::class, 'index'])->middleware('auth:admin')->name('admin.inventory');
Route::get('/admin/inventory/{company}', [AdminInventoryController::class, 'show'])->middleware('auth:admin')->name('admin.inventory.show');
Route::patch('/admin/inventory/{company}/items/{item}', [AdminInventoryController::class, 'remove'])->middleware('auth:admin')->name('admin.inventory.remove');
Route::get('/admin/reviews', [AdminReviewController::class, 'index'])->middleware('auth:admin')->name('admin.reviews');
Route::get('/admin/reviews/{company}', [AdminReviewController::class, 'show'])->middleware('auth:admin')->name('admin.reviews.show');
Route::put('/admin/reviews/{company}/{review}/feedback', [AdminReviewController::class, 'updateFeedback'])->middleware('auth:admin')->name('admin.reviews.feedback.update');
Route::patch('/admin/reviews/{company}/{review}/feedback', [AdminReviewController::class, 'removeFeedback'])->middleware('auth:admin')->name('admin.reviews.feedback');
Route::get('/admin/settings', [AdminSettingsController::class, 'index'])->middleware('auth:admin')->name('admin.settings');
Route::patch('/admin/settings/profile', [AdminSettingsController::class, 'update'])->middleware(['auth:admin', 'throttle:10,1'])->name('admin.settings.profile');
Route::post('/admin/settings/administrators', [AdminSettingsController::class, 'store'])->middleware(['auth:admin', 'throttle:10,1'])->name('admin.settings.administrators');
Route::get('/admin/reports', [AdminReportController::class, 'index'])->middleware('auth:admin')->name('admin.reports');
Route::get('/admin/reports/pdf', [AdminReportController::class, 'pdf'])->middleware('auth:admin')->name('admin.reports.pdf');
Route::get('/admin/reports/receipts/{invoice}', [AdminReportController::class, 'receipt'])->middleware('auth:admin')->name('admin.reports.receipt');
Route::get('/admin/subscriptions', [AdminSubscriptionController::class, 'index'])->middleware('auth:admin')->name('admin.subscriptions');
Route::patch('/admin/subscriptions/fees', [AdminSubscriptionController::class, 'updateRates'])->middleware('auth:admin')->name('admin.subscriptions.fees.update');
Route::patch('/admin/subscriptions/plans/{plan}/fee', [AdminSubscriptionController::class, 'updateFee'])->middleware('auth:admin')->name('admin.subscriptions.fee.update');
Route::get('/admin/subscriptions/marketplace/{payment}/receipt', [AdminSubscriptionController::class, 'marketplaceReceipt'])->middleware('auth:admin')->name('admin.subscriptions.marketplace.receipt');
Route::get('/admin/subscriptions/payments/{payment}/receipt', [AdminSubscriptionController::class, 'receipt'])->middleware('auth:admin')->name('admin.subscriptions.receipt');
Route::post('/admin/notifications/{notification}/read', [AdminDashboardController::class, 'markNotificationRead'])->whereNumber('notification')->middleware('auth:admin')->name('admin.notifications.read');
Route::post('/admin/notifications/mark-read', [AdminDashboardController::class, 'markAllNotificationsRead'])->middleware('auth:admin')->name('admin.notifications.mark-read');
Route::post('/admin/business/{business}/approve', [AdminDashboardController::class, 'approve'])->middleware('auth:admin')->name('admin.business.approve');
Route::post('/admin/business/{business}/request-changes', [AdminDashboardController::class, 'requestChanges'])->middleware('auth:admin')->name('admin.business.request-changes');
Route::post('/admin/business/{business}/reject', [AdminDashboardController::class, 'reject'])->middleware('auth:admin')->name('admin.business.reject');
Route::get('/admin/business/{business}/documents/{document}', [AdminDashboardController::class, 'document'])->middleware('auth:admin')->name('admin.business.document');
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
Route::post('/language', [LanguageController::class, 'update'])->name('language.update');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
Route::get('/profile-images/{filename}', function (string $filename) {
    $path = 'profile-images/'.$filename;
    $disk = Storage::disk('public');
    abort_unless($disk->exists($path), 404);

    return Response::make($disk->get($path), 200, [
        'Content-Type' => $disk->mimeType($path) ?: 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('profile.image');

Route::get('/listing-images/{filename}', function (string $filename) {
    $path = 'listing-images/'.$filename;
    $disk = Storage::disk('public');
    abort_unless($disk->exists($path), 404);

    return Response::make($disk->get($path), 200, [
        'Content-Type' => $disk->mimeType($path) ?: 'image/jpeg',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('listing.image');

Route::get('/inventory-images/{filename}', function (string $filename) {
    $path = 'inventory-images/'.$filename;
    $disk = Storage::disk('public');
    abort_unless($disk->exists($path), 404);

    return Response::make($disk->get($path), 200, [
        'Content-Type' => $disk->mimeType($path) ?: 'image/jpeg',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('inventory.image');

Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::get('/register/check-availability', [RegisteredUserController::class, 'checkAvailability'])->name('register.check');
Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
