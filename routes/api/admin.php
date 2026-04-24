<?php

// ════════════════════════════════════════════════════════════════════════════
// ADMIN ROUTES  —  all routes under /v1/admin/*
// ════════════════════════════════════════════════════════════════════════════

Route::prefix('admin')->group(function () {

    // ── Distributors ──────────────────────────────────────────────────────
    Route::prefix('distributors')->group(function () {
        Route::get('/',                 [App\Http\Controllers\Admin\DistributorController::class, 'index']);
        Route::get('/pending',          [App\Http\Controllers\Admin\DistributorController::class, 'pending']);
        Route::get('/{id}',             [App\Http\Controllers\Admin\DistributorController::class, 'show']);
        Route::post('/{id}/approve',    [App\Http\Controllers\Admin\DistributorController::class, 'approve']);
        Route::post('/{id}/reject',     [App\Http\Controllers\Admin\DistributorController::class, 'reject']);
        Route::post('/{id}/suspend',    [App\Http\Controllers\Admin\DistributorController::class, 'suspend']);
        Route::post('/{id}/reactivate', [App\Http\Controllers\Admin\DistributorController::class, 'reactivate']);
    });

    // ── Products ──────────────────────────────────────────────────────────
    Route::prefix('products')->group(function () {
        Route::get('/',             [App\Http\Controllers\Admin\ProductController::class, 'index']);
        Route::get('/categories',   [App\Http\Controllers\Admin\ProductController::class, 'categories']);
        Route::post('/',            [App\Http\Controllers\Admin\ProductController::class, 'store']);
        Route::get('/{id}',         [App\Http\Controllers\Admin\ProductController::class, 'show']);
        Route::post('/{id}/update', [App\Http\Controllers\Admin\ProductController::class, 'update']);
        Route::post('/{id}/stock',  [App\Http\Controllers\Admin\ProductController::class, 'updateStock']);
        Route::delete('/{id}',      [App\Http\Controllers\Admin\ProductController::class, 'destroy']);
    });

    // ── Analytics ─────────────────────────────────────────────────────────
    Route::prefix('analytics')->group(function () {
        Route::get('/demand-forecast',        [App\Http\Controllers\Admin\AnalyticsController::class, 'demandForecast']);
        Route::get('/raw-material-forecast',  [App\Http\Controllers\Admin\AnalyticsController::class, 'rawMaterialForecast']);
        Route::get('/distributor-heatmap',    [App\Http\Controllers\Admin\AnalyticsController::class, 'distributorHeatmap']);
        Route::get('/cohort-analysis',        [App\Http\Controllers\Admin\AnalyticsController::class, 'cohortAnalysis']);
        Route::get('/machine-utilization',    [App\Http\Controllers\Admin\AnalyticsController::class, 'machineUtilization']);
        Route::get('/waste-report',           [App\Http\Controllers\Admin\AnalyticsController::class, 'wasteReport']);
        Route::get('/platform-health',        [App\Http\Controllers\Admin\AnalyticsController::class, 'platformHealth']);
    });

    // ── Exports ───────────────────────────────────────────────────────────
    Route::prefix('exports')->group(function () {
        Route::get('/quickbooks',        [App\Http\Controllers\Admin\ExportController::class, 'quickbooksPayments']);
        Route::get('/sage',              [App\Http\Controllers\Admin\ExportController::class, 'sagePayments']);
        Route::get('/orders',            [App\Http\Controllers\Admin\ExportController::class, 'ordersCSV']);
        Route::get('/distributors',      [App\Http\Controllers\Admin\ExportController::class, 'distributorsCSV']);
        Route::get('/purchase-orders',   [App\Http\Controllers\Admin\ExportController::class, 'purchaseOrdersCSV']);
    });

    // ── Orders ────────────────────────────────────────────────────────────
    Route::prefix('orders')->group(function () {
        Route::get('/',                         [App\Http\Controllers\Admin\OrderController::class, 'index']);
        Route::get('/stats',                    [App\Http\Controllers\Admin\OrderController::class, 'stats']);
        Route::get('/{orderNumber}',            [App\Http\Controllers\Admin\OrderController::class, 'show']);
        Route::post('/{orderNumber}/status',    [App\Http\Controllers\Admin\OrderController::class, 'updateStatus']);
        Route::post('/{orderNumber}/payment',   [App\Http\Controllers\Admin\OrderController::class, 'confirmPayment']);
        Route::post('/{orderNumber}/logistics', [App\Http\Controllers\Admin\OrderController::class, 'addLogistics']);
    });

    // ── Production ────────────────────────────────────────────────────────
    Route::prefix('production')->group(function () {
        Route::get('/',                           [App\Http\Controllers\Admin\ProductionRequestController::class, 'index']);
        Route::get('/stats',                      [App\Http\Controllers\Admin\ProductionRequestController::class, 'stats']);
        Route::post('/',                          [App\Http\Controllers\Admin\ProductionRequestController::class, 'store']);
        Route::post('/from-order/{orderNumber}',  [App\Http\Controllers\Admin\ProductionRequestController::class, 'sendFromOrder']);
        Route::get('/{requestNumber}',            [App\Http\Controllers\Admin\ProductionRequestController::class, 'show']);
        Route::post('/{requestNumber}/status',    [App\Http\Controllers\Admin\ProductionRequestController::class, 'updateStatus']);
        Route::post('/{requestNumber}/materials', [App\Http\Controllers\Admin\ProductionRequestController::class, 'requestMaterials']);
    });

    // ── Procurement ───────────────────────────────────────────────────────
    // NOTE: static segments (/low-stock, /stats) MUST come before wildcard /{id} routes
    Route::prefix('procurement')->group(function () {
        Route::get('/materials',                           [App\Http\Controllers\Admin\ProcurementController::class, 'getMaterials']);
        Route::post('/materials',                          [App\Http\Controllers\Admin\ProcurementController::class, 'storeMaterial']);
        Route::get('/materials/low-stock',                 [App\Http\Controllers\Admin\ProcurementController::class, 'getLowStockMaterials']);
        Route::post('/materials/{id}/stock',               [App\Http\Controllers\Admin\ProcurementController::class, 'updateMaterialStock']);
        Route::get('/suppliers',                           [App\Http\Controllers\Admin\ProcurementController::class, 'getSuppliers']);
        Route::post('/suppliers',                          [App\Http\Controllers\Admin\ProcurementController::class, 'storeSupplier']);
        Route::post('/suppliers/{id}/rate',                [App\Http\Controllers\Admin\ProcurementController::class, 'rateSupplier']);
        Route::get('/purchase-orders',                     [App\Http\Controllers\Admin\ProcurementController::class, 'getPurchaseOrders']);
        Route::post('/purchase-orders',                    [App\Http\Controllers\Admin\ProcurementController::class, 'createPurchaseOrder']);
        Route::post('/purchase-orders/{poNumber}/status',  [App\Http\Controllers\Admin\ProcurementController::class, 'updatePOStatus']);
        Route::get('/stats',                               [App\Http\Controllers\Admin\ProcurementController::class, 'stats']);
    });

    // ── Staff Management ──────────────────────────────────────────────────
    Route::prefix('staff')->group(function () {
        Route::get('/',                 [App\Http\Controllers\Admin\StaffController::class, 'index']);
        Route::get('/stats',            [App\Http\Controllers\Admin\StaffController::class, 'stats']);
        Route::get('/roles',            [App\Http\Controllers\Admin\StaffController::class, 'getRoles']);
        Route::post('/',                [App\Http\Controllers\Admin\StaffController::class, 'store']);
        Route::get('/{id}',             [App\Http\Controllers\Admin\StaffController::class, 'show']);
        Route::post('/{id}/update',     [App\Http\Controllers\Admin\StaffController::class, 'update']);
        Route::post('/{id}/role',       [App\Http\Controllers\Admin\StaffController::class, 'changeRole']);
        Route::post('/{id}/suspend',    [App\Http\Controllers\Admin\StaffController::class, 'suspend']);
        Route::post('/{id}/reactivate', [App\Http\Controllers\Admin\StaffController::class, 'reactivate']);
        Route::delete('/{id}',          [App\Http\Controllers\Admin\StaffController::class, 'destroy']);
    });

    // ── Staff Profile ─────────────────────────────────────────────────────
    Route::prefix('staff/profile')->group(function () {
        Route::post('/update',          [App\Http\Controllers\Admin\StaffController::class, 'updateProfile']);
        Route::post('/change-password', [App\Http\Controllers\Admin\StaffController::class, 'changePassword']);
        Route::get('/my-activity',      [App\Http\Controllers\Admin\StaffController::class, 'myActivity']);
    });

    // Staff Internal Chat
    Route::prefix('staff-chat')->group(function () {
        Route::get('/rooms',                     [App\Http\Controllers\Admin\StaffChatController::class, 'getRooms']);
        Route::get('/staff',                     [App\Http\Controllers\Admin\StaffChatController::class, 'getStaffList']);
        Route::get('/stickers',                  [App\Http\Controllers\Admin\StaffChatController::class, 'getStickers']);
        Route::post('/dm',                       [App\Http\Controllers\Admin\StaffChatController::class, 'createDM']);
        Route::post('/group',                    [App\Http\Controllers\Admin\StaffChatController::class, 'createGroup']);
        Route::post('/last-seen',                [App\Http\Controllers\Admin\StaffChatController::class, 'updateLastSeen']);
        Route::get('/{roomId}/messages',         [App\Http\Controllers\Admin\StaffChatController::class, 'getMessages']);
        Route::post('/{roomId}/send',            [App\Http\Controllers\Admin\StaffChatController::class, 'sendMessage']);
        Route::post('/{roomId}/add-member',      [App\Http\Controllers\Admin\StaffChatController::class, 'addMember']);
        Route::post('/{roomId}/leave',           [App\Http\Controllers\Admin\StaffChatController::class, 'leaveGroup']);
        Route::post('/{roomId}/mute',            [App\Http\Controllers\Admin\StaffChatController::class, 'toggleMute']);
        Route::post('/messages/{messageId}/react',  [App\Http\Controllers\Admin\StaffChatController::class, 'addReaction']);
        Route::delete('/messages/{messageId}',      [App\Http\Controllers\Admin\StaffChatController::class, 'deleteMessage']);
    });

    // ── Pricing ───────────────────────────────────────────────────────────
    Route::prefix('pricing')->group(function () {
        Route::get('/discounts',                    [App\Http\Controllers\Admin\PricingController::class, 'getDiscounts']);
        Route::post('/discounts',                   [App\Http\Controllers\Admin\PricingController::class, 'createDiscount']);
        Route::delete('/discounts/{id}',            [App\Http\Controllers\Admin\PricingController::class, 'deleteDiscount']);
        Route::get('/flash-sales',                  [App\Http\Controllers\Admin\PricingController::class, 'getFlashSales']);
        Route::post('/flash-sales',                 [App\Http\Controllers\Admin\PricingController::class, 'createFlashSale']);
        Route::get('/volume-discounts/{productId}', [App\Http\Controllers\Admin\PricingController::class, 'getVolumeDiscounts']);
        Route::post('/volume-discounts',            [App\Http\Controllers\Admin\PricingController::class, 'createVolumeDiscount']);
        Route::get('/bundles',                      [App\Http\Controllers\Admin\PricingController::class, 'getBundles']);
        Route::post('/bundles',                     [App\Http\Controllers\Admin\PricingController::class, 'createBundle']);
    });

    // ── Price Negotiations ────────────────────────────────────────────────
    Route::prefix('negotiations')->group(function () {
        Route::get('/',                        [App\Http\Controllers\Admin\NegotiationController::class, 'index']);
        Route::get('/stats',                   [App\Http\Controllers\Admin\NegotiationController::class, 'stats']);
        Route::post('/{reference}/approve',    [App\Http\Controllers\Admin\NegotiationController::class, 'approve']);
        Route::post('/{reference}/counter',    [App\Http\Controllers\Admin\NegotiationController::class, 'counterOffer']);
        Route::post('/{reference}/reject',     [App\Http\Controllers\Admin\NegotiationController::class, 'reject']);
    });

    // ── Reports ───────────────────────────────────────────────────────────
    Route::prefix('reports')->group(function () {
        Route::get('/dashboard',        [App\Http\Controllers\Admin\ReportController::class, 'dashboard']);
        Route::get('/sales',            [App\Http\Controllers\Admin\ReportController::class, 'salesReport']);
        Route::get('/top-distributors', [App\Http\Controllers\Admin\ReportController::class, 'topDistributors']);
        Route::get('/top-products',     [App\Http\Controllers\Admin\ReportController::class, 'topProducts']);
        Route::get('/orders-by-state',  [App\Http\Controllers\Admin\ReportController::class, 'ordersByState']);
        Route::get('/payments',         [App\Http\Controllers\Admin\ReportController::class, 'paymentReport']);
        Route::get('/production',       [App\Http\Controllers\Admin\ReportController::class, 'productionReport']);
        Route::get('/stock',            [App\Http\Controllers\Admin\ReportController::class, 'stockReport']);
    });

    // ── Activity Logs ─────────────────────────────────────────────────────
    Route::prefix('activity-logs')->group(function () {
        Route::get('/',                [App\Http\Controllers\Admin\ActivityLogController::class, 'index']);
        Route::get('/user/{userId}',   [App\Http\Controllers\Admin\ActivityLogController::class, 'userLogs']);
        Route::get('/module/{module}', [App\Http\Controllers\Admin\ActivityLogController::class, 'moduleLogs']);
        Route::delete('/clear-old',    [App\Http\Controllers\Admin\ActivityLogController::class, 'clearOld']);
    });

    // ── Payments ──────────────────────────────────────────────────────────
    Route::prefix('payments')->group(function () {
        Route::get('/',                                   [App\Http\Controllers\Admin\PaymentController::class, 'index']);
        Route::get('/stats',                              [App\Http\Controllers\Admin\PaymentController::class, 'stats']);
        Route::get('/pending-bank-transfers',             [App\Http\Controllers\Admin\PaymentController::class, 'pendingBankTransfers']);
        Route::post('/bank-transfer/{reference}/verify',  [App\Http\Controllers\Admin\PaymentController::class, 'verifyBankTransfer']);
    });

    // ── Chat ──────────────────────────────────────────────────────────────
    Route::prefix('chat')->group(function () {
        Route::get('/',                              [App\Http\Controllers\Admin\ChatController::class, 'index']);
        Route::get('/stats',                         [App\Http\Controllers\Admin\ChatController::class, 'stats']);
        Route::get('/{conversationId}/messages',     [App\Http\Controllers\Admin\ChatController::class, 'messages']);
        Route::post('/{conversationId}/reply',       [App\Http\Controllers\Admin\ChatController::class, 'reply']);
        Route::post('/{conversationId}/assign',      [App\Http\Controllers\Admin\ChatController::class, 'assign']);
        Route::post('/{conversationId}/status',      [App\Http\Controllers\Admin\ChatController::class, 'updateStatus']);
        Route::post('/{conversationId}/escalate',    [App\Http\Controllers\Admin\ChatController::class, 'escalate']);
    });

    // ── Credit Management ─────────────────────────────────────────────────
    Route::prefix('credit')->group(function () {
        Route::get('/',                        [App\Http\Controllers\Admin\CreditController::class, 'index']);
        Route::get('/stats',                   [App\Http\Controllers\Admin\CreditController::class, 'stats']);
        Route::get('/overdue',                 [App\Http\Controllers\Admin\CreditController::class, 'overdue']);
        Route::post('/distributor/{id}/limit', [App\Http\Controllers\Admin\CreditController::class, 'setCreditLimit']);
    });

    // ── Disputes ──────────────────────────────────────────────────────────
    Route::prefix('disputes')->group(function () {
        Route::get('/',                          [App\Http\Controllers\Admin\DisputeController::class, 'index']);
        Route::get('/stats',                     [App\Http\Controllers\Admin\DisputeController::class, 'stats']);
        Route::get('/{reference}',               [App\Http\Controllers\Admin\DisputeController::class, 'show']);
        Route::post('/{reference}/status',       [App\Http\Controllers\Admin\DisputeController::class, 'updateStatus']);
        Route::post('/{reference}/resolve',      [App\Http\Controllers\Admin\DisputeController::class, 'resolve']);
        Route::post('/{reference}/assign',       [App\Http\Controllers\Admin\DisputeController::class, 'assign']);
    });

    // ── Delivery ──────────────────────────────────────────────────────────
    Route::prefix('delivery')->group(function () {
        Route::post('/confirm',             [App\Http\Controllers\Admin\DeliveryController::class, 'confirmDelivery']);
        Route::post('/split/{orderNumber}', [App\Http\Controllers\Admin\DeliveryController::class, 'createSplitDelivery']);
        Route::get('/split/{orderNumber}',  [App\Http\Controllers\Admin\DeliveryController::class, 'getSplitDeliveries']);
        Route::get('/qr-code/{orderNumber}',[App\Http\Controllers\Admin\DeliveryController::class, 'generateQRCode']);
    });

    // ── Settings ──────────────────────────────────────────────────────────
    Route::prefix('settings')->group(function () {
        Route::get('/',              [App\Http\Controllers\Admin\SettingsController::class, 'index']);
        Route::get('/{group}',       [App\Http\Controllers\Admin\SettingsController::class, 'getByGroup']);
        Route::post('/bulk-update',  [App\Http\Controllers\Admin\SettingsController::class, 'updateBulk']);
        Route::post('/{key}',        [App\Http\Controllers\Admin\SettingsController::class, 'update']);
    });

}); // end admin