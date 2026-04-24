<?php

// ════════════════════════════════════════════════════════════════════════════
// DISTRIBUTOR ROUTES  —  all routes under /v1/distributor/*
// ════════════════════════════════════════════════════════════════════════════

Route::prefix('distributor')->group(function () {

    // ── Draft Orders ──────────────────────────────────────────────────────
    Route::prefix('drafts')->group(function () {
        Route::get('/',                   [App\Http\Controllers\Distributor\DraftOrderController::class, 'index']);
        Route::post('/',                  [App\Http\Controllers\Distributor\DraftOrderController::class, 'store']);
        Route::post('/from-cart',         [App\Http\Controllers\Distributor\DraftOrderController::class, 'saveFromCart']);
        Route::post('/{id}/load-to-cart', [App\Http\Controllers\Distributor\DraftOrderController::class, 'loadToCart']);
        Route::post('/{id}/update',       [App\Http\Controllers\Distributor\DraftOrderController::class, 'update']);
        Route::delete('/{id}',            [App\Http\Controllers\Distributor\DraftOrderController::class, 'destroy']);
    });

    // ── Bulk Order ────────────────────────────────────────────────────────
    Route::prefix('bulk-order')->group(function () {
        Route::post('/upload',   [App\Http\Controllers\Distributor\DraftOrderController::class, 'bulkUpload']);
        Route::get('/template',  [App\Http\Controllers\Distributor\DraftOrderController::class, 'downloadTemplate']);
    });

    // ── Catalogue ─────────────────────────────────────────────────────────
    Route::prefix('catalogue')->group(function () {
        Route::get('/',             [App\Http\Controllers\Distributor\CatalogueController::class, 'index']);
        Route::get('/categories',   [App\Http\Controllers\Distributor\CatalogueController::class, 'categories']);
        Route::get('/featured',     [App\Http\Controllers\Distributor\CatalogueController::class, 'featured']);
        Route::get('/new-arrivals', [App\Http\Controllers\Distributor\CatalogueController::class, 'newArrivals']);
        Route::get('/{id}',         [App\Http\Controllers\Distributor\CatalogueController::class, 'show']);
    });

    // ── Cart ──────────────────────────────────────────────────────────────
    Route::prefix('cart')->group(function () {
        Route::get('/',             [App\Http\Controllers\Distributor\CartController::class, 'index']);
        Route::post('/add',         [App\Http\Controllers\Distributor\CartController::class, 'add']);
        Route::post('/{id}/update', [App\Http\Controllers\Distributor\CartController::class, 'update']);
        Route::delete('/{id}',      [App\Http\Controllers\Distributor\CartController::class, 'remove']);
        Route::delete('/',          [App\Http\Controllers\Distributor\CartController::class, 'clear']);
    });

    // ── Orders ────────────────────────────────────────────────────────────
    Route::prefix('orders')->group(function () {
        Route::get('/',                       [App\Http\Controllers\Distributor\OrderController::class, 'index']);
        Route::post('/place',                 [App\Http\Controllers\Distributor\OrderController::class, 'placeOrder']);
        Route::get('/{orderNumber}',          [App\Http\Controllers\Distributor\OrderController::class, 'show']);
        Route::post('/{orderNumber}/reorder', [App\Http\Controllers\Distributor\OrderController::class, 'reorder']);
        Route::post('/{orderNumber}/cancel',  [App\Http\Controllers\Distributor\OrderController::class, 'cancel']);
    });

    // ── Price Negotiations ────────────────────────────────────────────────
    Route::prefix('negotiations')->group(function () {
        Route::get('/',                        [App\Http\Controllers\Distributor\NegotiationController::class, 'index']);
        Route::post('/',                       [App\Http\Controllers\Distributor\NegotiationController::class, 'store']);
        Route::post('/{reference}/accept',     [App\Http\Controllers\Distributor\NegotiationController::class, 'acceptOffer']);
        Route::post('/{reference}/reject',     [App\Http\Controllers\Distributor\NegotiationController::class, 'rejectOffer']);
    });

    // ── Disputes ──────────────────────────────────────────────────────────
    Route::prefix('disputes')->group(function () {
        Route::get('/',              [App\Http\Controllers\Distributor\DisputeController::class, 'index']);
        Route::post('/',             [App\Http\Controllers\Distributor\DisputeController::class, 'store']);
        Route::get('/{reference}',   [App\Http\Controllers\Distributor\DisputeController::class, 'show']);
    });

    // ── Chat ──────────────────────────────────────────────────────────────
    Route::prefix('chat')->group(function () {
        Route::get('/',                          [App\Http\Controllers\Distributor\ChatController::class, 'index']);
        Route::post('/start',                    [App\Http\Controllers\Distributor\ChatController::class, 'start']);
        Route::get('/{conversationId}/messages', [App\Http\Controllers\Distributor\ChatController::class, 'messages']);
        Route::post('/{conversationId}/send',    [App\Http\Controllers\Distributor\ChatController::class, 'sendMessage']);
    });

    // ── Profile ───────────────────────────────────────────────────────────
    Route::prefix('profile')->group(function () {
        Route::get('/',                 [App\Http\Controllers\Distributor\ProfileController::class, 'index']);
        Route::post('/update',          [App\Http\Controllers\Distributor\ProfileController::class, 'update']);
        Route::post('/change-password', [App\Http\Controllers\Distributor\ProfileController::class, 'changePassword']);
        Route::get('/statement',        [App\Http\Controllers\Distributor\ProfileController::class, 'statement']);
        Route::get('/orders',           [App\Http\Controllers\Distributor\ProfileController::class, 'orderHistory']);
        Route::post('/wishlist',        [App\Http\Controllers\Distributor\ProfileController::class, 'addToWishlist']);
    });

    // ── Pricing ───────────────────────────────────────────────────────────
    Route::prefix('pricing')->group(function () {
        Route::post('/apply-discount',             [App\Http\Controllers\Distributor\PricingController::class, 'applyDiscount']);
        Route::get('/flash-sales',                 [App\Http\Controllers\Distributor\PricingController::class, 'flashSales']);
        Route::get('/volume-discounts/{productId}',[App\Http\Controllers\Distributor\PricingController::class, 'volumeDiscounts']);
        Route::get('/bundles',                     [App\Http\Controllers\Distributor\PricingController::class, 'bundles']);
    });

    // ── Payments ──────────────────────────────────────────────────────────
    Route::prefix('payments')->group(function () {
        Route::post('/paystack/initialize',    [App\Http\Controllers\Distributor\PaymentController::class, 'initializePaystack']);
        Route::post('/paystack/verify',        [App\Http\Controllers\Distributor\PaymentController::class, 'verifyPaystack']);
        Route::post('/flutterwave/initialize', [App\Http\Controllers\Distributor\PaymentController::class, 'initializeFlutterwave']);
        Route::post('/bank-transfer',          [App\Http\Controllers\Distributor\PaymentController::class, 'submitBankTransfer']);
        Route::get('/history',                 [App\Http\Controllers\Distributor\PaymentController::class, 'history']);
    });

    // ── Wallet ────────────────────────────────────────────────────────────
    Route::prefix('wallet')->group(function () {
        Route::get('/',              [App\Http\Controllers\Distributor\WalletController::class, 'index']);
        Route::post('/topup',        [App\Http\Controllers\Distributor\WalletController::class, 'topUp']);
        Route::post('/topup/verify', [App\Http\Controllers\Distributor\WalletController::class, 'verifyTopUp']);
        Route::post('/pay',          [App\Http\Controllers\Distributor\WalletController::class, 'payWithWallet']);
    });

    // ── Credit ────────────────────────────────────────────────────────────
    Route::prefix('credit')->group(function () {
        Route::get('/',       [App\Http\Controllers\Distributor\CreditController::class, 'index']);
        Route::post('/pay',   [App\Http\Controllers\Distributor\CreditController::class, 'payWithCredit']);
        Route::post('/repay', [App\Http\Controllers\Distributor\CreditController::class, 'repay']);
    });

    // ── Delivery Addresses ────────────────────────────────────────────────
    Route::prefix('delivery-addresses')->group(function () {
        Route::get('/',              [App\Http\Controllers\Distributor\DeliveryController::class, 'index']);
        Route::post('/',             [App\Http\Controllers\Distributor\DeliveryController::class, 'store']);
        Route::post('/{id}/update',  [App\Http\Controllers\Distributor\DeliveryController::class, 'update']);
        Route::delete('/{id}',       [App\Http\Controllers\Distributor\DeliveryController::class, 'destroy']);
        Route::post('/{id}/default', [App\Http\Controllers\Distributor\DeliveryController::class, 'setDefault']);
    });

}); // end distributor