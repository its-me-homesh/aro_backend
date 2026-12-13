<?php

namespace App\Http\Controllers\Api\Aro;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Entity;
use App\Models\User;
use App\Models\AuthToken;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Http\Resources\User\UserResource;
use App\Http\Controllers\Api\Permission\PermissionApiController;

class AroApiController extends Controller
{
    public function updateData(Request $request)
    {
        Log::info('Received ARO user data update request: ', $request->all());
        if ($request->header('token') != env('ARO_SECRET_KEY')) {
            Log::info("Unauthorized ARO user data update attempt with token: " . $request->header('token'));
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        try {

            if ($request->id == null) {
                return response()->json(['message' => 'User ID is required'], 400);
            }
            $user = User::where('aro_id', $request->id)->first();
            if ($user) {
                // Update user fields
                $user->first_name = $request->first_name;
                $user->last_name = $request->last_name;
                $user->email = $request->email;
                $user->mobile = $request->phone;
                if ($request->filled('password')) {
                    $user->password = Hash::make($request->password);
                }
                if ($request->has('state')) {
                    $user->active = ($request->state === 'active') ? true : false;
                }
                $user->save();
                // Optionally update roles/entities if needed
                return response()->json(['message' => 'User updated successfully'], 200);
            } else {
                if ($request->client_role_id == 1) {
                    $user = User::create([
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'email' => $request->email,
                        'user_type' => 'company',
                        'mobile' => $request->phone,
                        'password' => Hash::make($request->password),
                        'email_verified_at' => now(),
                        'active' => true,
                        'aro_id' => $request->id,
                        'image_path' => $request->avatar ?? null,
                        'thumbnail_image_path' => $request->avatar ?? null,
                    ]);
                    $user->assignRole('Decision Maker');

                    $entity = Entity::create([
                        'name' => $request->company_name,
                        'legal_name' => $request->company_name,
                        'email' => $request->email,
                        'phone_number' => $request->phone,
                        'website_link' => $request->website_url,
                        'user_type' => 'company',
                        'head_user_id' => $user->id,
                    ]);
                    $entity->users()->syncWithoutDetaching([
                        $user->id => ['created_by_id' => $user->id]
                    ]);

                    // Sync permissions to all entities
                    $this->syncPermissionsForNewUser($entity->slug, $user);
                    $user->active = true;
                    $user->save();
                } else {

                    $user = User::create([
                        'first_name' => $request->first_name,
                        'last_name' => $request->last_name,
                        'email' => $request->email,
                        'user_type' => 'individual',
                        'mobile' => $request->phone,
                        'password' => Hash::make($request->password),
                        'email_verified_at' => now(),
                        'active' => true,
                        'aro_id' => $request->id,
                        'image_path' => $request->avatar ?? null,
                        'thumbnail_image_path' => $request->avatar ?? null,
                    ]);
                    $user->assignRole('Agent');

                    // Check if the email ends with '@axcapital.ae' or '@axdesign.ae'
                    if (str_ends_with($request->email, '@axcapital.ae') || str_ends_with($request->email, '@axdesign.ae')) {
                        $entity = Entity::find(1);
                    } else {
                        $entity = Entity::where('id', 5)->first();
                    }

                    $user->entities()->syncWithoutDetaching([
                        $entity->id => ['created_by_id' => $user->id]
                    ]);

                    // Sync permissions to all entities
                    $this->syncPermissionsForNewUser($entity->slug, $user);
                    $user->active = true;
                    $user->save();
                }
                return response()->json(['message' => 'User created successfully'], 201);
            }
        } catch (\Exception $e) {
            Log::error('Error in ARO user data update: ' . $e->getMessage() . ' Line: ' . $e->getLine());
            return response()->json(['message' => 'Error creating company', 'error' => $e->getMessage()], 500);
        }
    }

    public function aroLoginGenerateToken(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);
        $authUser = auth()->user();
        if ($validator->fails()) {
            return $this->sendException('Validation Error', $validator->errors(), 422);
        }

        try {
            $user = User::where('email', $request->email)->where('active', True)->first();


            if ($user) {

                $existingToken = AuthToken::where('user_id', $user->id)->first();
                if ($existingToken) {
                    $existingToken->delete();
                }
                $auth_token = generateAlpha(32);
                AuthToken::create([
                    'user_id' => $user->id,
                    'token' => $auth_token,
                    'ip_address' => $request->ip(),
                    'coming_from' => 'aro',
                    'is_active' => true,
                    'expires_at' => now()->endOfDay()
                ]);

                $redirect_url = "https://app.aro.ae/aro-login-auth?token=" . $auth_token;
                Log::info("Aro Login Token generated for user id: " . $user->id . " with redirect url: " . $redirect_url);
                $data = ['redirect_url' => $redirect_url, 'token' => $auth_token];

                return $this->sendDataResponse($data, 'Login created successfully');
            } else {

                return $this->sendException(error: 'Invalid credentials');
            }
        } catch (\Throwable $th) {
            info($th->getMessage());
            return $this->sendException(error: $th->getMessage(), line: $th->getLine(), file: $th->getFile());
        }
    }

    public function aroLogin(Request $request)
    {
        try {
            $slug = $request->token;
            Log::info("Aro Login attempt with token: " . $slug);
            $token = AuthToken::where('token', $slug)->where('is_active', true)->where('expires_at', '>=', now())->first();
            if ($token) {
                $user = User::where('id', $token->user_id)->first();
                if ($user) {
                    $token->is_active = false;
                    $token->save();
                    Auth::login($user);
                    $expiresAt = now()->endOfDay();
                    $bearer_token = $user->createToken('authToken', [], $expiresAt)->plainTextToken;
                    $user = UserResource::make($user);
                    return response()->json(['token' => $bearer_token, 'token_type' => 'Bearer', 'user' => $user]);
                }
            } else {
                return $this->sendException(error: 'Invalid token');
            }
        } catch (\Throwable $th) {
            Log::channel('discord')->error("Error in Secondary login to deals =>" . $th->getMessage());
            return $this->sendException(error: $th->getMessage(), line: $th->getLine(), file: $th->getFile());
        }
    }

    /**
     * Helper method to sync permissions from entity 5 to newly created entity for the user's role
     */
    private function syncPermissionsForNewUser($entitySlug, $user)
    {
        try {
            // Get the role assigned to the user
            $userRole = $user->roles->first();

            if (!$userRole) {
                Log::warning('No role found for user: ' . $user->id);
                return;
            }

            // Get entity 5 (source entity)
            $sourceEntity = Entity::where('id', 5)->first();
            if (!$sourceEntity) {
                Log::warning('Source entity (ID 5) not found');
                return;
            }

            // Get the target entity
            $targetEntity = Entity::where('slug', $entitySlug)->first();
            if (!$targetEntity) {
                Log::warning('Target entity not found: ' . $entitySlug);
                return;
            }

            // Get all permissions from entity 5 that the role has
            $sourcePermissions = $userRole->permissions()
                ->where('entity_id', $sourceEntity->id)
                ->get();

            Log::info('Syncing ' . $sourcePermissions->count() . ' permissions from entity 5 to entity ' . $targetEntity->id . ' for role ' . $userRole->name);

            // For each permission from entity 5, create or find the equivalent permission in the new entity
            foreach ($sourcePermissions as $sourcePerm) {
                $targetPermission = \Spatie\Permission\Models\Permission::firstOrCreate([
                    'name' => $sourcePerm->name,
                    'module' => $sourcePerm->module,
                    'label' => $sourcePerm->label,
                    'group' => $sourcePerm->group,
                    'entity_id' => $targetEntity->id,
                    'guard_name' => 'web',
                ], [
                    'level' => $sourcePerm->level,
                    'order' => $sourcePerm->order,
                    'status' => $sourcePerm->status,
                    'slug' => $sourcePerm->slug,
                ]);

                // Assign the permission to the role for the new entity
                $userRole->givePermissionTo($targetPermission);
            }

            Log::info('Successfully synced permissions for user ' . $user->id . ' role ' . $userRole->name);
        } catch (\Exception $e) {
            Log::error('Error syncing permissions for new user: ' . $e->getMessage() . ' Line: ' . $e->getLine());
        }
    }
}
