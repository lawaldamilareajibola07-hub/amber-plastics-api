<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        // Step 1 — Validate input
        $validator = Validator::make($request->all(), [
            // Personal Info
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'email'            => 'required|email|unique:users,email',
            'phone'            => 'required|string|unique:users,phone',
            'password'         => 'required|string|min:8|confirmed',

            // Business Info
            'business_name'    => 'required|string|max:200',
            'cac_number'       => 'required|string|unique:distributors,cac_number',
            'business_address' => 'required|string',
            'city'             => 'required|string',
            'state'            => 'required|string',

            // Contact
            'contact_person'   => 'required|string',
            'contact_phone'    => 'required|string',
            'contact_email'    => 'required|email',

            // Documents
            'cac_document'     => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'id_document'      => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',

            // Referral (optional)
            'referral_code'    => 'nullable|string|exists:distributors,referral_code',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Step 2 — Upload documents
        $cacDocumentPath = null;
        $idDocumentPath  = null;

        if ($request->hasFile('cac_document')) {
            $cacDocumentPath = $request->file('cac_document')
                ->store('documents/cac', 'public');
        }

        if ($request->hasFile('id_document')) {
            $idDocumentPath = $request->file('id_document')
                ->store('documents/id', 'public');
        }

        // Step 3 — Create user and distributor in one transaction
        DB::beginTransaction();

        try {
            // Create user account
            $user = User::create([
                'first_name'   => $request->first_name,
                'last_name'    => $request->last_name,
                'email'        => $request->email,
                'phone'        => $request->phone,
                'password'     => $request->password,
                'account_type' => 'distributor',
                'status'       => 'pending',
            ]);

            // Find referrer if referral code provided
            $referredBy = null;
            if ($request->referral_code) {
                $referrer   = Distributor::where(
                    'referral_code',
                    $request->referral_code
                )->first();
                $referredBy = $referrer?->id;
            }

            // Create distributor profile
            $distributor = Distributor::create([
                'user_id'          => $user->id,
                'business_name'    => $request->business_name,
                'cac_number'       => $request->cac_number,
                'business_address' => $request->business_address,
                'city'             => $request->city,
                'state'            => $request->state,
                'contact_person'   => $request->contact_person,
                'contact_phone'    => $request->contact_phone,
                'contact_email'    => $request->contact_email,
                'cac_document'     => $cacDocumentPath,
                'id_document'      => $idDocumentPath,
                'referred_by'      => $referredBy,
            ]);

            // Assign distributor role
            $user->assignRole('distributor');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Registration successful. Your account is pending approval. We will notify you via email and SMS once approved.',
                'data'    => [
                    'user' => [
                        'id'         => $user->id,
                        'full_name'  => $user->full_name,
                        'email'      => $user->email,
                        'phone'      => $user->phone,
                        'status'     => $user->status,
                    ],
                    'distributor' => [
                        'distributor_id'  => $distributor->distributor_id,
                        'business_name'   => $distributor->business_name,
                        'referral_code'   => $distributor->referral_code,
                    ],
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}