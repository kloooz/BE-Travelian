<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\SellerRegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Seller;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Register a new USER
     */
    public function register(RegisterRequest $request)
    {
        try {
            DB::beginTransaction();

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'USER', // Only USER can register via this endpoint
                'is_active' => true,
            ]);

            // Create user profile
            UserProfile::create([
                'user_id' => $user->id,
                'phone' => $request->phone,
                'address' => $request->address,
                'date_of_birth' => $request->date_of_birth,
                'id_card_number' => $request->id_card_number,
            ]);

            // Generate token
            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            return ResponseHelper::success([
                'user' => $user->load('userProfile'),
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Registration successful', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Registration failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Register a new ADMIN (Special Endpoint)
     */
    public function registerAdmin(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'admin_secret' => 'required|string', // Simple security check
        ]);

        // Validate Secret
        if ($request->admin_secret !== env('ADMIN_REGISTRATION_SECRET', 'secret_admin_key')) {
            return ResponseHelper::error('Invalid admin secret key', 403);
        }

        try {
            DB::beginTransaction();

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'ADMIN',
                'is_active' => true,
            ]);

            // Admin also gets a profile
            UserProfile::create([
                'user_id' => $user->id,
                'address' => 'Admin HQ',
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            return ResponseHelper::success([
                'user' => $user->load('userProfile'),
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Admin registration successful', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Admin registration failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Register a new SELLER
     */
    public function registerSeller(SellerRegisterRequest $request)
    {
        try {
            DB::beginTransaction();

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'SELLER',
                'is_active' => true,
            ]);

            // Create seller profile
            $seller = Seller::create([
                'user_id' => $user->id,
                'business_name' => $request->business_name,
                'business_license' => $request->business_license,
                'phone' => $request->phone,
                'address' => $request->address,
                'is_verified' => false, // Require Admin approval? Default to false or true based on policy.
            ]);

            // Generate token
            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            return ResponseHelper::success([
                'user' => $user->load('seller'),
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Seller registration successful', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::error('Seller registration failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Login for all roles
     */
    public function login(LoginRequest $request)
    {
        try {
            // Attempt authentication
            if (!Auth::attempt($request->only('email', 'password'))) {
                return ResponseHelper::error('Invalid credentials', 401);
            }

            $user = Auth::user();

            // Check if user is active
            if (!$user->is_active) {
                return ResponseHelper::error('Your account is inactive', 403);
            }

            // Generate token
            $token = $user->createToken('auth_token')->plainTextToken;

            // Load relationships based on role
            if ($user->isSeller()) {
                $user->load('seller');
            } elseif ($user->isUser() || $user->isAdmin()) {
                $user->load('userProfile');
            }

            return ResponseHelper::success([
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Login successful');

        } catch (\Exception $e) {
            return ResponseHelper::error('Login failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        try {
            // Revoke current token
            $request->user()->currentAccessToken()->delete();

            return ResponseHelper::success(null, 'Logout successful');

        } catch (\Exception $e) {
            return ResponseHelper::error('Logout failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request)
    {
        try {
            $user = $request->user();

            // Load relationships based on role
            if ($user->isSeller()) {
                $user->load('seller');
            } elseif ($user->isUser() || $user->isAdmin()) {
                $user->load('userProfile');
            }

            return ResponseHelper::success($user);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to get user data: ' . $e->getMessage(), 500);
        }
    }
}
