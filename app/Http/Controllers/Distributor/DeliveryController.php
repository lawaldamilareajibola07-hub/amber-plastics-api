<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAddress;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryController extends Controller
{
    // Get all delivery addresses
    public function index(Request $request)
    {
        $addresses = DeliveryAddress::where('user_id', $request->user()->id)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $addresses,
        ]);
    }

    // Add delivery address
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'label'         => 'required|string|max:50',
            'contact_name'  => 'required|string',
            'contact_phone' => 'required|string',
            'address'       => 'required|string',
            'city'          => 'required|string',
            'state'         => 'required|string',
            'landmark'      => 'nullable|string',
            'is_default'    => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // If setting as default remove existing default
        if ($request->is_default) {
            DeliveryAddress::where('user_id', $request->user()->id)
                ->update(['is_default' => false]);
        }

        $address = DeliveryAddress::create([
            'user_id'       => $request->user()->id,
            'label'         => $request->label,
            'contact_name'  => $request->contact_name,
            'contact_phone' => $request->contact_phone,
            'address'       => $request->address,
            'city'          => $request->city,
            'state'         => $request->state,
            'landmark'      => $request->landmark,
            'is_default'    => $request->is_default ?? false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Delivery address added successfully.',
            'data'    => $address,
        ], 201);
    }

    // Update delivery address
    public function update(Request $request, $id)
    {
        $address = DeliveryAddress::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found.',
            ], 404);
        }

        if ($request->is_default) {
            DeliveryAddress::where('user_id', $request->user()->id)
                ->where('id', '!=', $id)
                ->update(['is_default' => false]);
        }

        $address->update($request->only([
            'label', 'contact_name', 'contact_phone',
            'address', 'city', 'state', 'landmark', 'is_default',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Delivery address updated successfully.',
            'data'    => $address->fresh(),
        ]);
    }

    // Delete delivery address
    public function destroy(Request $request, $id)
    {
        $address = DeliveryAddress::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found.',
            ], 404);
        }

        $address->delete();

        return response()->json([
            'success' => true,
            'message' => 'Delivery address deleted successfully.',
        ]);
    }

    // Set as default
    public function setDefault(Request $request, $id)
    {
        DeliveryAddress::where('user_id', $request->user()->id)
            ->update(['is_default' => false]);

        $address = DeliveryAddress::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found.',
            ], 404);
        }

        $address->update(['is_default' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Default delivery address updated.',
            'data'    => $address,
        ]);
    }
}