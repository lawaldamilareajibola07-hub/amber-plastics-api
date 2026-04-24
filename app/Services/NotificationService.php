<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    // Send to one user
    public static function send(
        int $userId,
        string $title,
        string $message,
        string $type,
        ?string $referenceType = null,
        ?string $referenceId = null,
        bool $isPopup = false,
        ?string $popupType = null,
        ?array $popupData = null
    ): Notification {
        return Notification::create([
            'user_id'        => $userId,
            'title'          => $title,
            'message'        => $message,
            'type'           => $type,
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'is_popup'       => $isPopup,
            'popup_type'     => $popupType,
            'popup_data'     => $popupData,
        ]);
    }

    // Send to multiple users
    public static function sendToMany(
        array $userIds,
        string $title,
        string $message,
        string $type,
        ?string $referenceType = null,
        ?string $referenceId = null
    ): void {
        foreach ($userIds as $userId) {
            self::send(
                $userId,
                $title,
                $message,
                $type,
                $referenceType,
                $referenceId
            );
        }
    }

    // Send to all staff of a role
    public static function sendToRole(
        string $role,
        string $title,
        string $message,
        string $type,
        ?string $referenceType = null,
        ?string $referenceId = null
    ): void {
        $users = User::role($role)->get();

        foreach ($users as $user) {
            self::send(
                $user->id,
                $title,
                $message,
                $type,
                $referenceType,
                $referenceId
            );
        }
    }

    // Send to all distributors
    public static function sendToAllDistributors(
        string $title,
        string $message,
        string $type
    ): void {
        $distributors = User::where('account_type', 'distributor')
            ->where('status', 'active')
            ->get();

        foreach ($distributors as $distributor) {
            self::send(
                $distributor->id,
                $title,
                $message,
                $type
            );
        }
    }

    // Order notifications
    public static function orderPlaced(int $userId, string $orderNumber): void
    {
        self::send(
            $userId,
            'Order Placed Successfully',
            "Your order {$orderNumber} has been placed and is awaiting confirmation.",
            'order',
            'order',
            $orderNumber
        );

        // Notify sales managers
        self::sendToRole(
            'sales_manager',
            'New Order Received',
            "A new order {$orderNumber} has been placed and needs confirmation.",
            'order',
            'order',
            $orderNumber
        );
    }

    public static function orderStatusChanged(
        int $userId,
        string $orderNumber,
        string $status
    ): void {
        $messages = [
            'confirmed'  => "Your order {$orderNumber} has been confirmed.",
            'packed'     => "Your order {$orderNumber} has been packed and is ready for dispatch.",
            'dispatched' => "Your order {$orderNumber} is on its way to you.",
            'delivered'  => "Your order {$orderNumber} has been delivered successfully.",
            'cancelled'  => "Your order {$orderNumber} has been cancelled.",
        ];

        $popupTypes = [
            'confirmed'  => 'order_confirmed',
            'dispatched' => 'order_dispatched',
            'delivered'  => 'order_delivered',
        ];

        $isPopup = in_array($status, ['confirmed', 'dispatched', 'delivered']);

        self::send(
            $userId,
            'Order ' . ucfirst($status),
            $messages[$status] ?? "Your order {$orderNumber} status updated to {$status}.",
            'order',
            'order',
            $orderNumber,
            $isPopup,
            $popupTypes[$status] ?? null,
            $isPopup ? ['order_number' => $orderNumber, 'status' => $status] : null
        );
    }

    // Production notifications
    public static function productionRequestCreated(string $requestNumber): void
    {
        self::sendToRole(
            'production_manager',
            'New Production Request',
            "A new production request {$requestNumber} has been sent to your team.",
            'production',
            'production_request',
            $requestNumber
        );
    }

    public static function materialsRequested(string $requestNumber): void
    {
        self::sendToRole(
            'procurement_officer',
            'Raw Materials Needed',
            "Production request {$requestNumber} requires raw materials. Please check and raise a PO.",
            'procurement',
            'production_request',
            $requestNumber
        );
    }

    public static function materialsReady(string $requestNumber): void
    {
        self::sendToRole(
            'production_manager',
            'Materials Ready',
            "Raw materials for production request {$requestNumber} are now available.",
            'production',
            'production_request',
            $requestNumber
        );
    }

    public static function readyForDispatch(string $requestNumber): void
    {
        self::sendToRole(
            'logistics_officer',
            'Goods Ready for Dispatch',
            "Production request {$requestNumber} is completed. Goods are ready for dispatch.",
            'logistics',
            'production_request',
            $requestNumber
        );
    }

    // Distributor notifications
    public static function distributorApproved(int $userId): void
    {
        self::send(
            $userId,
            'Account Approved — Welcome to Amber Plastics!',
            'Congratulations! Your distributor account has been approved. You can now browse products and place orders.',
            'account',
            null,
            null,
            true,
            'account_approved',
            ['message' => 'Your account is now active']
        );
    }

    public static function distributorRejected(int $userId, string $reason): void
    {
        self::send(
            $userId,
            'Account Not Approved',
            "Your distributor account was not approved. Reason: {$reason}. Please contact support for assistance.",
            'account'
        );
    }

    // Payment notifications
    public static function paymentConfirmed(
        int $userId,
        string $orderNumber,
        string $amount
    ): void {
        self::send(
            $userId,
            'Payment Confirmed',
            "Payment of ₦{$amount} for order {$orderNumber} has been confirmed.",
            'payment',
            'order',
            $orderNumber,
            true,
            'payment_confirmed',
            ['order_number' => $orderNumber, 'amount' => $amount]
        );
    }

    // Low stock notifications
    public static function lowStockAlert(string $productName, int $quantity): void
    {
        self::sendToRole(
            'inventory_manager',
            'Low Stock Alert',
            "{$productName} is running low. Only {$quantity} units remaining.",
            'inventory'
        );
    }
}