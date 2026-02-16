<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use OpenApi\Annotations as OA;

class AuthController extends Controller
{
    /**
     * Normalize password (decode if base64 encoded by frontend)
     */
    private function normalizePassword($password)
    {
        // Check if password is base64 encoded
        $decoded = base64_decode($password, true);
        
        // If decoding works and re-encoding matches original, it's base64
        if ($decoded !== false && base64_encode($decoded) === $password) {
            return $decoded;
        }
        
        return $password;
    }

    /**
     * @OA\Post(
     *     path="/api/register",
     *     tags={"Auth"},
     *     summary="Register a new user",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","password_confirmation"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123"),
     *             @OA\Property(property="phone", type="string", example="08123456789"),
     *             @OA\Property(property="address", type="string", example="Jl. Sudirman No. 1"),
     *             @OA\Property(property="date_of_birth", type="string", format="date", example="1990-01-01"),
     *             @OA\Property(property="id_card_number", type="string", example="1234567890123456")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Registration successful"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request"
     *     )
     * )
     */
    public function register(RegisterRequest $request)
    {
        try {
            DB::beginTransaction();

            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($this->normalizePassword($request->password)),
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
                'password' => Hash::make($this->normalizePassword($request->password)),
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
     * @OA\Post(
     *     path="/api/login",
     *     tags={"Auth"},
     *     summary="Login user",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid credentials"
     *     )
     * )
     */
    public function login(LoginRequest $request)
    {
        try {
            // Attempt authentication with normalized password
            $credentials = [
                'email' => $request->email,
                'password' => $this->normalizePassword($request->password)
            ];

            if (!Auth::attempt($credentials)) {
                return ResponseHelper::error('Invalid credentials', 401);
            }

            $user = Auth::user();

            // Check if user is active
            if (!$user->is_active) {
                return ResponseHelper::error('Your account is inactive', 403);
            }

            // Generate token
            $token = $user->createToken('auth_token')->plainTextToken;

            // Load relationships
            $user->load('userProfile');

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
     * @OA\Post(
     *     path="/api/logout",
     *     tags={"Auth"},
     *     summary="Logout user",
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Logout successful"
     *     )
     * )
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
     * @OA\Get(
     *     path="/api/me",
     *     tags={"Auth"},
     *     summary="Get authenticated user info",
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="User info retrieved successfully"
     *     )
     * )
     */
    public function me(Request $request)
    {
        try {
            $user = $request->user();
            $user->load('userProfile');

            return ResponseHelper::success($user);

        } catch (\Exception $e) {
            return ResponseHelper::error('Failed to get user data: ' . $e->getMessage(), 500);
        }
    }
}
