<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Resources\Parameters\PermissionResource;
use App\Http\Resources\User\UserResource;
use App\Models\Document;
use App\Models\Entity;
use App\Models\User;
use App\Traits\FilesTrait;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;


class AuthApiController extends Controller
{
    use FilesTrait;
    /**
     * Register a new user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterUserRequest $request)
    {
        DB::beginTransaction();
        try {
            $validatedData = $request->validated();

            // Check if the user is already registered
            $existingUser = User::where('email', $request->email)->first();
            if ($existingUser) {
                return $this->sendException(
                    message: 'An account with this email already exists. Please try another email address.',
                    status: Response::HTTP_CONFLICT,
                    error: 'User with this email already exists.',
                    sendMessage: false
                );
            }
            if ($request->user_type == 'company') {
                $existingCompanyUser = Entity::where('name', $request->entity_name)->first();
                if ($existingCompanyUser) {
                    return $this->sendException(
                        message: 'An entity with this name is already registered. Please try a different name.',
                        status: Response::HTTP_CONFLICT,
                        error: 'Entity with this name already exists.',
                        sendMessage: false
                    );
                }
            }

            // Create a new user
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'user_type' => $request->user_type,
                'password' => Hash::make($request->password),
                'active' => false,
            ]);

            if ($request->user_type == 'company') {
                $entity = Entity::create([
                    'name' => $request->entity_name,
                    'legal_name' => $request->entity_legal_name,
                    'email' => $request->entity_email,
                    'phone_number' => $request->entity_phone_number,
                    'website_link' => $request->website_link,
                    'user_type' => $request->user_type,
                    'head_user_id' => $user->id,
                ]);

                if (isset($validatedData['file'])) {
                    $file = $validatedData['file'];
                    $path = 'upload/entity_documents/' . $entity->slug;
                    $filesData = $this->uploadDocument($file, $path);
                    if (isset($filesData['files'])) {
                        $fileData['name'] = $file->getClientOriginalName();
                        $fileData['full_path'] = $filesData['files']['watermark'] ?? $filesData['files']['original'];
                        $fileData['thumbnail_path'] = $filesData['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $filesData['files']['original'] ?? null;
                    }
                    $documentsData['documents'][] = $fileData;

                    $documentIds = [];
                    foreach ($documentsData['documents'] ?? [] as $fileData) {
                        $document = Document::create(array_merge($fileData, ['user_id' => $user->id]));
                        $documentIds[] = $document->id;
                    }
                    $entity->documents()->attach($documentIds);
                }
                $user->assignRole('Decision Maker');
            } else {
                $entity = Entity::where('id', 1)->first();
                $user->assignRole('Agent');
                if (isset($validatedData['file'])) {
                    $file = $validatedData['file'];
                    $path = 'upload/user_documents/' . $user->name;
                    $filesData = $this->uploadDocument($file, $path);
                    if (isset($filesData['files'])) {
                        $fileData['full_path'] = $filesData['files']['watermark'] ?? $filesData['files']['original'];
                        $fileData['thumbnail_path'] = $filesData['files']['thumbnail'] ?? null;
                        $fileData['original_path'] = $filesData['files']['original'] ?? null;
                    }
                    $documentsData['documents'][] = $fileData;

                    $documentIds = [];
                    foreach ($documentsData['documents'] ?? [] as $fileData) {
                        $fileData['name'] = $file->getClientOriginalName();
                        $document = Document::create(array_merge($fileData, ['user_id' => $user->id]));
                        $documentIds[] = $document->id;
                    }
                    $user->documents()->attach($documentIds);
                }
            }
            $user->entities()->syncWithoutDetaching([
                $entity->id => ['created_by_id' => $user->id]
            ]);
            $user->save();
            // event(new Registered($user));
            $user->sendEmailVerificationNotification();
            DB::commit();
            $user = UserResource::make($user);

            return $this->sendSuccessResponse('Success', 'User registered successfully, Please verify your email.', Response::HTTP_CREATED);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Authenticate a user and return the access token.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['No account found with this email.'],
            ]);
        }

        if (! $user->active) {
            throw ValidationException::withMessages([
                'email' => ['Your account is inactive. Please contact support.'],
            ]);
        }

        if (! Auth::attempt(['email' => $request->email, 'password' => $request->password], $request->remember)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }
        
        $user = $request->user();
        if (!$user->hasVerifiedEmail()) {
            Auth::logout(); // Log the user out immediately
            throw ValidationException::withMessages([
                'email' => ['Your email address is not verified. Please verify it before logging in.'],
            ]);
        }
        $user->load(['roles', 'entities']);
        if ($user->hasRole('Super Admin')) {
            $entities = Entity::where('active', true)->get();
            $mergedEntities = $user->entities->merge($entities);
            $user->setRelation('entities', $mergedEntities);
        } else {
            $entities = [];
        }
        /*
        $remember = $request->boolean('remember');
       
        $token = $user->createToken($remember ? 'auth_token_remember' : 'auth_token', ['*'], $remember ? null : now()->addWeek());
        $token = $user->createToken(
            $remember ? 'auth_token_remember' : 'auth_token',
            ['*'],
            $remember ? null : now()->addMinutes(2) // Correct method for 2-minute expiry
        );
        $user = UserResource::make($user);
        return $this->sendDataResponse(['token' => $token->plainTextToken, 'user' => $user], 'User Login Successfully');
        */
        $token = $user->createToken('authToken')->plainTextToken;
        $user = UserResource::make($user);
        return $this->sendDataResponse(['token' => $token, 'user' => $user], 'User Login Successfully');
    }

    public function getPermissions(Request $request)
    {
        try {
            $request->validate([
                'entity' => 'nullable|exists:entities,slug',
            ]);
            $entity = null;
            if ($request?->entity) {
                $entity = Entity::where('slug', $request->entity)->first();
            }
            $authUser = auth()->user();
            if ($authUser->hasRole('Super Admin')) {
                $entity = Entity::where('active', true)->first();
                // If the user is a super admin, return all permissions
                $permissions = Permission::when($entity, function ($q) use ($entity) {
                    $q->where(function ($q) use ($entity) {
                        $q->where('entity_id', $entity->id)->orWhereNull('entity_id');
                    });
                })->get();


                //$permissions = Permission::get();

            } else {
                if (!$entity) {
                    return $this->sendPermissionDenied(title: 'Entity not found');
                }
                // If the user is not a super admin, return their assigned permissions
                // get permission for the specific entity
                $permissions = $authUser->getAllPermissions()
                    ->when($entity, function ($q) use ($entity) {
                        $q->where(function ($q) use ($entity) {
                            $q->where('entity_id', $entity->id)->orWhereNull('entity_id');
                        });
                    });
                // $permissions = $authUser->getAllPermissions();
            }
            return $this->sendDataResponse(PermissionResource::collection($permissions));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        try {
            $request->user()->tokens()->delete();
            return $this->sendDataResponse([], 'Logged out successfully');
        } catch (\Throwable $exception) {
            return $this->sendException('Error', 'An error occurred while logut.', $exception->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR, line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function emailVerification(Request $request, $id, $hash)
    {
        try {
            $user = User::find($id);
            if (! $user) {
                return $this->sendException(message: 'We couldn’t find an account matching this verification link.', status:Response::HTTP_NOT_FOUND);
            }
            if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
                return $this->sendException(message:'The verification link is invalid or has been tampered with.', status:Response::HTTP_FORBIDDEN);
            }
            if ($user->hasVerifiedEmail()) {
                return $this->sendSuccessResponse(message:'Your email is already verified. You can log in directly.');
            }
            $user->markEmailAsVerified();
            event(new Verified($user));
            return $this->sendSuccessResponse(message:'Your email has been verified. You can now log in to your account.');
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
