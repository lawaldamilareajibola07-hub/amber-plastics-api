<?php

return [

    // Auth
    'login_success'         => 'Login successful. Welcome back :name!',
    'login_failed'          => 'Incorrect password. :remaining attempts remaining.',
    'account_locked'        => 'Your account has been temporarily locked. Please try again later.',
    'account_pending'       => 'Your account is still pending approval. We will notify you once approved.',
    'account_suspended'     => 'Your account has been suspended. Please contact support.',
    'logout_success'        => 'Logged out successfully.',
    'register_success'      => 'Registration successful. Your account is pending approval.',
    'password_reset_sent'   => 'A 6-digit reset code has been sent to your :field.',
    'password_reset_success'=> 'Password reset successfully. Please login with your new password.',
    '2fa_sent'              => '2FA code sent. Please verify to complete login.',
    '2fa_invalid'           => 'Invalid 2FA code.',
    '2fa_expired'           => '2FA code has expired. Please login again.',

    // Orders
    'order_placed'          => 'Order placed successfully!',
    'order_cancelled'       => 'Order cancelled successfully.',
    'cart_empty'            => 'Your cart is empty. Add products before placing an order.',
    'order_not_found'       => 'Order not found.',
    'already_delivered'     => 'This order has already been delivered.',
    'already_paid'          => 'This order has already been paid.',

    // Products
    'product_not_found'     => 'Product not found.',
    'insufficient_stock'    => 'Insufficient stock. Only :quantity units available.',
    'moq_error'             => 'Minimum order quantity for this product is :moq units.',
    'added_to_cart'         => ':product added to cart successfully.',

    // Payments
    'payment_success'       => 'Payment verified successfully.',
    'payment_failed'        => 'Payment verification failed.',
    'insufficient_wallet'   => 'Insufficient wallet balance.',
    'insufficient_credit'   => 'Insufficient credit. Available credit is ₦:available.',
    'bank_transfer_submitted'=> 'Bank transfer details submitted. Our team will verify within 24 hours.',
    'wallet_topup_success'  => 'Wallet topped up successfully.',

    // General
    'not_found'             => ':item not found.',
    'validation_failed'     => 'Validation failed.',
    'server_error'          => 'Something went wrong. Please try again.',
    'unauthorized'          => 'You are not authorized to perform this action.',
    'success'               => 'Operation completed successfully.',
];