<?php

namespace App\Http\Controllers\Api\Contact;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\StoreContactEventRequest;
use App\Http\Requests\Contact\StoreContactRequest;
use App\Http\Requests\Contact\UpdateContactRequest;


// Requests
use App\Http\Requests\Upload\UploadImageRequest;

use App\Http\Requests\User\UpdateColumn;

// Includes
use App\Http\Resources\Contact\ContactEditResource;
use App\Http\Resources\Contact\ContactListResource;
use App\Http\Resources\Contact\ContactViewResource;
use App\Http\Resources\Listing\ListingListResource;

// Services
use App\Http\Resources\ModuleSetting\ModuleSettingResource;
use App\Http\Resources\User\UserMiniResource;
use App\Models\Contact;
use App\Models\ContactDocument;
use App\Models\ContactNote;
use App\Models\CustomField;
use App\Models\Document;
use App\Models\Entity;
use App\Models\Event;
use App\Models\Listing;
use App\Models\ModuleSetting;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Type;
use App\Models\User;
use App\Services\Common\UserQueryByType;
use App\Services\Contact\ContactAdvanceFilterPermission;
use App\Services\Contact\ContactCreatePermission;
use App\Services\Contact\ContactDeletePermission;
use App\Services\Contact\ContactEditPermission;
use App\Services\Contact\ContactListPermission;
use App\Services\Contact\ContactService;
use App\Services\Contact\ContactViewPermission;
use App\Traits\FilesTrait;
use App\Traits\FiltersTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class ContactApiController extends Controller
{
    use FiltersTrait;
    use FilesTrait;
    protected $contactEditPermission;
    protected $contactCreatePermission;
    protected $contactViewPermission;
    protected $contactListPermission;
    protected $contactDeletePermission;
    protected $contactAdvanceFilterPermission;
    protected $getUserQueryByType;
    protected $contactService;

    public function __construct(
        ContactEditPermission $contactEditPermission,
        ContactCreatePermission $contactCreatePermission,
        ContactViewPermission $contactViewPermission,
        ContactDeletePermission $contactDeletePermission,
        ContactListPermission $contactListPermission,
        ContactAdvanceFilterPermission $contactAdvanceFilterPermission,
        UserQueryByType $getUserQueryByType,
        ContactService $contactService
    ) {
        $this->contactEditPermission = $contactEditPermission;
        $this->contactCreatePermission = $contactCreatePermission;
        $this->contactViewPermission = $contactViewPermission;
        $this->contactListPermission = $contactListPermission;
        $this->contactDeletePermission = $contactDeletePermission;
        $this->contactAdvanceFilterPermission = $contactAdvanceFilterPermission;
        $this->getUserQueryByType = $getUserQueryByType;
        $this->contactService = $contactService;
    }

    public function index(Request $request)
    {
        try {
            $request->validate([
                'entity' => 'required|exists:entities,slug',
            ]);
            $authUser = auth()->user();

            $superAdmin = $authUser->hasRole('Super Admin');

            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactListPermission->getContactsQuery($authUser, $entity->id)
                ->when($request->with, function ($query, $with) {
                    // Filter the relations that exist in the Listing model
                    $validRelations = collect($with)->filter(function ($relation) {
                        return method_exists(Contact::class, $relation); // Check if the relation exists on the model
                    })->toArray();

                    // Load only valid relations
                    return $query->with($validRelations);
                });
            // Get the filters from the request
            $filters = $request->input('filters', []);
            // Define the relations and their respective fields to search in
            $relations = [
                'users' => 'uuid',
                'country' => 'id',
                'state' => 'id',
                'city' => 'id',
            ];

            // Apply the filters to the query
            foreach ($filters as $filter) {
                $query = $this->getFilteredQuery($query, $filter, $relations);
            }

            // Get the search query and search fields from the request
            $searchQuery = $request->input('searchTerm');
            $searchFields = ['first_name', 'last_name', 'mobile', 'email'];

            // Apply the search query to the query
            if ($searchQuery) {
                $query = $this->getFilteredQuery($query, [], $relations, $searchQuery, $searchFields);
            }
            $sortColumn = request()->input('sortBy', 'updated_at') ?? 'updated_at'; // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc') ?? 'desc';

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $contactsPaginated = $query->orderBy($sortColumn, $sortDirection)->paginate($perPage, ['*'], 'page', $page);
            $allChildrens = getUserAllChildrenIds($authUser->id, $entity->id);
            $directChildrens = getUserDirectChildrenIds($authUser->id, $entity->id);
            $departmentUsers = getDepratmentUserIds($authUser->department_id, $entity->id);
            $request->merge([
                'entity_id' => $entity->id,
                'allChildrens' => $allChildrens,
                'directChildrens' => $directChildrens,
                'departmentUsers' => $departmentUsers
            ]);

            $contacts = ContactListResource::collection($contactsPaginated);

            return $this->sendPaginationResponse($contacts);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function store(StoreContactRequest $request)
    {
        try {
            $authUser = auth()->user();
            $requestData = $request->validated();

            $contact = $this->contactService->handleContact($requestData, $authUser);

            return $this->sendDataResponse(data: ContactViewResource::make($contact), title: trans('messages.Contact Created successfully'));
        } catch (\Exception $e) {
            if ($e->getCode() === 403) {
                return $this->sendPermissionDenied(title: trans('errors.Unauthorized'), message: $e->getMessage());
            }
            return $this->sendException(error: $e->getMessage(), line: $e->getLine(), file: $e->getFile());
        }
    }

    public function show(Request $request, $uuid)
    {
        try {
            $data = $request->validate([
                'with' => 'nullable|array',
                'entity' => 'required|exists:entities,slug',
            ]);
            // validate entity in slug as well
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $with = $data['with'] ?? [];
            $data = $query
                ->where('uuid', $uuid)
                ->when($with, function ($query, $with) {
                    return $query->with($with);
                })
                ->firstOrFail();

            if ($data) {
                $request->merge(['entity_id' => $entity->id]);
                return $this->sendDataResponse(ContactViewResource::make($data));
            } else {
                return $this->sendException(message: trans('errors.Contact not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function edit(Request $request, $uuid)
    {
        try {
            $data = $request->validate([
                'with' => 'nullable|array',
                'entity' => 'required|exists:entities,slug'
            ]);
            $with = $data['with'] ?? [];
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $contact = Contact::where('uuid', $uuid)->when($with, function ($q) use ($with) {
                $q->with($with);
            })->firstOrFail();

            $entity = Entity::where('slug',  $data['entity'])->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            $canEdit = $this->contactEditPermission->canEditContact($authUser, $contact, $entity->id);
            // $customFieldsValues = $contact->customFieldsValues()->with('customField')->get();
            // $customFields = CustomField::where('custom_field_model', Contact::class);
            // $hasCustomField = in_array(Contact::class, setting('custom_field_models', []));
            // if ($hasCustomField) {
            // }
            if ($canEdit) {
                $request->merge(['entity_id' => $entity->id]);
                return $this->sendDataResponse(ContactEditResource::make($contact));
            } else {
                return $this->sendException(message: trans('errors.Contact not found'), status: 404);
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function update(UpdateContactRequest $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole('Super Admin');
            $requestData = $request->validated();

            $contact = Contact::where('uuid', $uuid)->firstOrFail();
            $entity = Entity::where('slug',  $requestData['entity'])->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            if (!$this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                return $this->sendPermissionDenied();
            }

            $contact = $this->contactService->updateContact($contact, $requestData, $authUser, $entity, $authUser);

            return $this->sendDataResponse(ContactViewResource::make($contact), trans('messages.Contact Updated successfully'));
        } catch (\Exception $e) {
            return $this->sendException(error: $e->getMessage(), line: $e->getLine(), file: $e->getFile());
        }
    }

    public function addContactUser(Request $request)
    {
        try {
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'user_uuid' => 'required|exists:users,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole("Super Admin");
            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            $user = User::where('uuid', $data['user_uuid'])->firstOrFail();
            $entity = Entity::where('slug',  $request->entity)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            $userQuery = $this->getUserQueryByType->getUserQuery($authUser, "Edit", "Contact", $entity->id);
            $user = $userQuery->where('uuid', $data['user_uuid'])->first() ?? null;
            if (!$entity || !$user) {
                return $this->sendPermissionDenied();
            }

            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $contact->users()->attach($user->id, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function removeContactUser(Request $request)
    {
        try {
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'user_uuid' => 'required|exists:users,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $authUser = auth()->user();
            $superAdmin = $authUser->hasRole("Super Admin");
            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            $user = User::where('uuid', $data['user_uuid'])->firstOrFail();
            $entity = Entity::where('slug',  $request->entity)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];
            $userQuery = $this->getUserQueryByType->getUserQuery($authUser, "Edit", "Contacts", $entity->id);
            $user = $userQuery->where('uuid', $data['user_uuid'])->first() ?? null;
            if (!$entity || !$user) {
                return $this->sendPermissionDenied();
            }

            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $contact->users()->detach([
                    $user->id
                ]);
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function destroy($uuid, Request $request)
    {
        try {
            $data = $request->validate([
                'entity' => 'required|exists:entities,slug',
            ]);
            $entity = Entity::where('slug', $data['entity'])->first() ?? null;

            $authUser = auth()->user();
            $getRelations = Contact::getForbiddenRelations();
            $contactToDelete = Contact::with($getRelations)->where('uuid', $uuid)->firstOrFail();

            if ($this->contactDeletePermission->canDeleteContact($authUser, $entity->id)) {
                $forbiddenRelationCounts = $contactToDelete->getForbiddenRelationCounts();
                if (!empty($forbiddenRelationCounts)) {
                    return $this->sendException(message: trans('errors.Relational Data Found'), status: 403);
                }

                $contactToDelete->delete();
                return $this->sendSuccessResponse(message: trans('messages.Contact Deleted Successfully'));
            }
            return $this->sendPermissionDenied(title: trans('errors.Unauthorized'), message: trans('errors.You are not authorized to delete this user'));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function uploadMedia(UploadImageRequest $request)
    {
        try {
            $data = $request->validated();

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = $file->getClientOriginalName() . uniqid();
                $path = 'upload/contacts';
                $data = $this->saveImageWithVersions($file, $path, $filename);
            }
            if (isset($data['files'])) {
                return $this->sendDataResponse($data['files']);
            } else {
                return $data;
            }
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function fetchModuleSettingsForFilter()
    {
        try {
            $authUser = auth()->user();
            $query = $this->contactAdvanceFilterPermission->getContactAdvanceFilterQuery($authUser);
            $filters = $query->first();
            if (!$filters) {
                return $this->sendPermissionDenied();
            }
            return $this->sendDataResponse(ModuleSettingResource::make($filters));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function fetchModuleSettingsForForm(Request $request)
    {
        try {
            $authUser = auth()->user();
            $request->validate([
                'type' => 'required|string|in:Create,Update',
                'entity' => 'required|exists:entities,slug',
            ]);
            $moduleSettings = null;
            $entity = Entity::where('slug', $request->entity)->first() ?? null;
            $permissionLevels = [
                'Contacts ' . $request->type . ' Level 6',
                'Contacts ' . $request->type . ' Level 5',
                'Contacts ' . $request->type . ' Level 4',
                'Contacts ' . $request->type . ' Level 3',
                'Contacts ' . $request->type . ' Level 2',
                'Contacts ' . $request->type . ' Level 1',
            ];
            foreach ($permissionLevels as $permissionName) {
                if ($authUser->hasPermissionTo($permissionName, $entity->id)) {
                    $permission = Permission::where('name', $permissionName)->first();

                    if ($permission) {
                        $moduleSettings = ModuleSetting::where('model', 'App\Models\Contact')
                            ->where('permission_id', $permission->id)
                            ->first();
                    }
                }
            }
            return $this->sendDataResponse(ModuleSettingResource::make($moduleSettings));
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function updateColumn(UpdateColumn $request, $uuid)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();
            $contact = Contact::where('uuid', $uuid)->firstOrFail();
            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {

                $contact->update([$data['column'] => $data['value']]);
                return $this->sendDataResponse(data: ContactViewResource::make($contact), message: trans('messages.Contact Updated Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function syncContactTags(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'tags' => 'required|array',
                'tags.*' => 'string',
                'entity' => 'required|exists:entities,slug',
            ]);

            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $tagNames = $data['tags'];
                $tags = [];
                foreach ($tagNames as $tagName) {
                    $tag = Tag::firstOrCreate(['name' => strtoupper($tagName), 'entity_id' => $entity->id, 'user_id' => $authUser->id]);
                    $tags[] = $tag->id;
                }
                $contact->tags()->syncWithoutDetaching($tags);
                return $this->sendSuccessResponse(message: trans('messages.Contact Tags Synced Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function removeContactTag(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'id' => 'required|exists:tags,id',
                'entity' => 'required|exists:entities,slug',
            ]);

            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $tag = Tag::find($data['id']);
                $contact->tags()->detach($tag);
                return $this->sendSuccessResponse(message: trans('messages.Contact Tags Removed Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function createContactEvent(StoreContactEventRequest $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validated();

            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            $entity = Entity::where('slug', $data['entity'])->first() ?? null;
            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $data['eventable_id'] = $contact->id;
                $data['eventable_type'] = Contact::class;

                if ($data['type']) {
                    $type = Type::where('name', $data['type'])->first();
                    $data['type_id'] = $type->id;
                }


                $event = Event::create($data);

                if ($data['users'] ?? false) {
                    $users = User::whereIn('uuid', $data['users'])->pluck('id');
                    $event->users()->sync($users);
                }

                return $this->sendSuccessResponse($event, message: trans('messages.Contact Event Created Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function createContactNote(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'note' => 'required|string',
                'attachment' => 'nullable|string',
                'entity' => 'required|exists:entities,slug',
            ]);

            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $note = Note::create($data);
                $contact->notes()->attach($note->id, [
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                return $this->sendSuccessResponse($note, message: trans('messages.Contact Note Created Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function updateContactDocument(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'document_uuid' => 'required|exists:documents,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)
                ->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                })
                ->first();

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $document = Document::where('uuid', $data['document_uuid'])->firstOrFail();

                $data = [
                    'name' => $request->name ?? null,
                    'file_name' => $request->file_name ?? null,
                    'document_number' => $request->document_number ?? null,
                    'password' => $request->password ?? null,
                    'description' => $request->description ?? null,
                    'expiry_date' => $request->expiry_date ?? null,
                    'thumbnail_path' => $request->thumbnail_path ?? null,
                    'full_path' => $request->full_path ?? null,
                    'original_path' => $request->original_path ?? null,
                    'extension' => $request->extension ?? null,
                    'size' => $request->size ?? null,
                    'meta' => $request->meta ?? null,
                    'active' => $request->active ?? true,
                    'type_id' => $request->type_id ?? null,
                    'category_id' => $request->category_id ?? null,
                    'updated_by_id' => $authUser->id,
                ];

                $document->update($data);

                return $this->sendSuccessResponse($document, trans('messages.Contact Document Updated Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function createContactDocuments(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'documents' => 'required|array',
                'entity' => 'required|exists:entities,slug',
            ]);

            $contact = Contact::where('uuid', $data['uuid'])->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)
                ->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                })
                ->first();

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $documents = [];

                foreach ($data['documents'] as $docData) {
                    $document = new Document([
                        'uuid' => Str::uuid()->toString(),
                        'name' => $docData['name'] ?? null,
                        'file_name' => $docData['file_name'] ?? null,
                        'document_number' => $docData['document_number'] ?? null,
                        'password' => $docData['password'] ?? null,
                        'description' => $docData['description'] ?? null,
                        'expiry_date' => $docData['expiry_date'] ? Carbon::parse($docData['expiry_date']) : null,
                        'thumbnail_path' => $docData['thumbnail_path'] ?? null,
                        'full_path' => $docData['full_path'] ?? null,
                        'original_path' => $docData['original_path'] ?? null,
                        'extension' => $docData['extension'] ?? null,
                        'size' => $docData['size'] ?? null,
                        'meta' => $docData['meta'] ?? null,
                        'active' => $docData['active'] ?? true,
                        'type_id' => $docData['type_id'] ?? null,
                        'category_id' => $docData['category_id'] ?? null,
                        'created_by_id' => $authUser->id,
                        'updated_by_id' => $authUser->id,
                    ]);

                    $document->save();
                    $contact->documents()->attach($document->id, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $documents[] = $document->id;
                }
                $docs = Document::whereIn('id', $documents)->first();
                return $this->sendDataResponse($docs, title: trans('messages.Contact Document Created Successfully'));
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }


    public function getContactEvents(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'type_id' => 'nullable|exists:types,id',
                'term' => 'nullable|string',
                'entity' => 'required|exists:entities,slug',
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }

            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $with = $data['with'] ?? [];
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->when($with, function ($query, $with) {
                    return $query->with($with);
                })
                ->first();
            if (!$contact) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'start_date_time'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            $eventsQuery = $this->contactViewPermission->getEventsQuery($authUser, $entity->id, $contact);
            $events = $eventsQuery
                ->when($data['type_id'] ?? null, function ($query, $type_id) {
                    $query->where('type_id', $type_id);
                })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where('title', 'ILIKE', "%$term%");
                })
                ->orderBy($sortColumn, $sortDirection)
                ->with('type', 'users', 'createdBy', 'updatedBy')
                ->latest('start_date_time')
                ->paginate($perPage, ['*'], 'page', $page);
            return $this->sendPaginationResponse($events);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactActivityLogs(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'entity' => 'required|exists:entities,slug',
                'created_at' => 'nullable|date_format:Y-m-d'
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($contact)) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            // return $contact->id;


            $logsQuery = $this->contactViewPermission->getActivityLogsQuery($authUser, $entity->id, $contact->id);

            $logs = $logsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('note', 'ILIKE', "%$term%");
            })
                ->when($request->searchTerm, function ($q, $term) {
                    $q->where(function ($q) use ($term) {
                        $q->where('properties', 'ILIKE', "%$term%")->orWhere('description', 'ILIKE', "%$term%");
                    });
                })
                ->when($request->created_at, function ($q, $created_at) {
                    $q->whereDate('created_at', "<=", $created_at);
                })
                ->with('causer')
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return $this->sendPaginationResponse($logs);
        } catch (\Exception $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactNotes(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($contact)) {
                return $this->sendPermissionDenied();
            }
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');

            $notesQuery = $this->contactViewPermission->getNotesQuery($authUser, $entity->id, $contact->id);

            $notes = $notesQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('note', 'ILIKE', "%$term%");
            })
                ->orderBy($sortColumn, $sortDirection)
                ->with('createdBy')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($notes);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactTags(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->first();
            if (empty($contact)) {
                return $this->sendPermissionDenied();
            }

            $tagsQuery = $this->contactViewPermission->getTagsQuery($authUser, $entity->id, $contact);

            $tags = $tagsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->with(['user' => function ($query) {
                    $query->select('id', 'uuid', 'name', 'thumbnail_image_path', 'email');
                }])
                ->latest('tags.created_at')
                ->select('tags.id', 'tags.name', 'tags.user_id')
                ->get();

            return $this->sendDataResponse($tags);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactUsers(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->firstOrFail();
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            $usersQuery = $this->contactViewPermission->getUsersQuery($authUser, $entity->id, $contact->id);
            $users = $usersQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('name', 'ILIKE', "%$term%");
            })
                ->orderBy($sortColumn, $sortDirection)
                ->with(['createdBy', 'contacts' => function ($q) use ($contact) {
                    $q->where('contacts.id', $contact->id);
                }])
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
            $usersResource = UserMiniResource::collection($users);
            return $this->sendPaginationResponse($usersResource);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactListings(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);

            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->firstOrFail();
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            $dataQuery = $this->contactViewPermission->getListingsQuery($authUser, $entity->id, $contact->id);
            $data = $dataQuery->when($request->searchTerm, function ($q, $term) {
                $q->where('title', 'ILIKE', "%$term%")
                    ->orWhere('unit_number', 'ILIKE', "%$term%")
                    ->orWhere('ref_number', 'ILIKE', "%$term%");
            })
                ->orderBy($sortColumn, $sortDirection)
                ->when($request->with, function ($query, $with) {
                    // Filter the relations that exist in the Listing model
                    $validRelations = collect($with)->filter(function ($relation) {
                        return method_exists(Listing::class, $relation); // Check if the relation exists on the model
                    })->toArray();
                    // Load only valid relations
                    return $query->with($validRelations);
                })
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);
            $listingsResource = ListingListResource::collection($data);
            return $this->sendPaginationResponse($listingsResource);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
    public function getContactDocuments(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'entity' => 'required|exists:entities,slug',

            ]);
            $page = $request->input('page', 1);
            $perPage = $request->input('itemsPerPage', 10);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $query = $this->contactViewPermission->getContactsQuery($authUser, $entity->id);
            $contact = $query
                ->where('uuid', $data['uuid'])
                ->firstOrFail();
            $sortColumn = request()->input('sortBy', 'created_at'); // Default to 'id' if no sorting column is provided
            $sortDirection = request()->input('orderBy', 'desc');
            // return $contact->id;
            $documentsQuery = $this->contactViewPermission->getDocumentsQuery($authUser, $entity->id, $contact->id);
            $documents = $documentsQuery->when($request->searchTerm, function ($q, $term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'ILIKE', "%$term%")->orWhere('description', 'ILIKE',  "%$term%");
                });
            })
                ->orderBy($sortColumn, $sortDirection)
                ->with('createdBy')
                ->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            return $this->sendPaginationResponse($documents);
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function deleteContactDocument(Request $request)
    {
        try {
            $authUser = auth()->user();
            $data = $request->validate([
                'uuid' => 'required|exists:contacts,uuid',
                'document_uuid' => 'required|exists:documents,uuid',
                'entity' => 'required|exists:entities,slug',
            ]);
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)->where('active', true)->when(!$superAdmin, function ($q) {
                $q->whereHas('users', function ($q) {
                    $q->where('users.id', auth()->id());
                });
            })->first() ?? [];

            if (empty($entity)) {
                return $this->sendPermissionDenied();
            }
            $document = Document::where('uuid', $data['document_uuid'])->firstOrFail();

            $contact = Contact::where('uuid', $data['uuid'])->whereHas('entities', function ($q) use ($entity) {
                $q->where('entities.id', $entity->id);
            })->firstOrFail();
            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                $contactDocument = ContactDocument::where('document_id', $document->id)
                    ->where('contact_id', $contact->id)
                    ->first();
                $document->delete();
                $contactDocument->delete();
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }

    public function updateContactEntities(Request $request)
    {
        $request->validate([
            'uuid' => 'required|exists:contacts,uuid',
            'entity' => 'required|exists:entities,slug',
            'entities' => 'required|array',
            'entities.*' => 'exists:entities,uuid'
        ]);

        try {
            $authUser = auth()->user();
            $contact = Contact::where('uuid', $request->uuid)->firstOrFail();
            $superAdmin = $authUser->hasRole('Super Admin');
            $entity = Entity::where('slug', $request->entity)
                ->where('active', true)
                ->when(!$superAdmin, function ($q) {
                    $q->whereHas('users', function ($q) {
                        $q->where('users.id', auth()->id());
                    });
                })
                ->firstOrFail();

            if ($this->contactEditPermission->canEditContact($authUser, $contact, $entity->id)) {
                // Retrieve all related entities
                $relatedEntityIds = $entity->relatedData()->pluck('id')->toArray();
                $relatedEntityUuids = Entity::whereIn('id', $relatedEntityIds)->pluck('uuid')->toArray();

                // Check if all entities in the request are related
                foreach ($request->entities as $entityUuid) {
                    if (!in_array($entityUuid, $relatedEntityUuids)) {
                        return $this->sendException(error: "One or more entities are not related to the specified entity.");
                    }
                }

                $entityIds = Entity::whereIn('uuid', $request->entities)->pluck('id');
                $contact->entities()->sync($entityIds);
                return $this->sendSuccessResponse();
            } else {
                return $this->sendPermissionDenied();
            }
        } catch (\Throwable $exception) {
            return $this->sendException(error: $exception->getMessage(), line: $exception->getLine(), file: $exception->getFile());
        }
    }
}
