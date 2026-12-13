<?php

namespace App\Services\Contact;

use App\Http\Requests\Contact\UpdateContactRequest;
use App\Models\Contact;
use App\Models\Entity;
use App\Models\Name;
use App\Models\User;
use App\Resources\ContactResource;
use App\Services\Contact\ContactCreatePermission;
use App\Services\Contact\ContactUpdateService;

class ContactService
{
    protected $contactEditPermission;
    protected $contactCreatePermission;

    public function __construct(
        ContactEditPermission $contactEditPermission,
        ContactCreatePermission $contactCreatePermission,

    ) {
        $this->contactEditPermission = $contactEditPermission;
        $this->contactCreatePermission = $contactCreatePermission;
    }
    public function handleContact($requestData, $authUser)
    {
        $superAdmin = $authUser->hasRole('Super Admin');

        $entity = Entity::where('slug', $requestData['entity'])->when(!$superAdmin, function ($q) {
            $q->whereHas('users', function ($q) {
                $q->where('users.id', auth()->id());
            });
        })->first() ?? [];

        if (empty($entity)) {
            throw new \Exception(trans('errors.Entity not found'), 403);
        }

        $relatedEntites = $entity->relatedData();
        $mobileNumber = str_replace(" ", "",  $requestData['mobile']);
        $existingContact = Contact::where('mobile', $mobileNumber)
            ->whereHas('entities', function ($q) use ($relatedEntites) {
                $q->whereIn('entities.id', $relatedEntites->pluck('id'));
            })
            ->orWhere('email', $requestData['email'])
            ->first();
        $user = User::where('uuid', $requestData['users'])->first();

        if ($existingContact) {
            if ($this->contactEditPermission->canEditContact($authUser, $existingContact, $entity->id)) {
                return $this->updateContact($existingContact, $requestData, $authUser, $entity, $user);
            } else {
                throw new \Exception(trans('errors.Unauthorized'), 403);
            }
        } else {
            if ($this->contactCreatePermission->canCreateContact($user, $requestData, $entity->id)) {
                return $this->createContact($requestData, $entity, $user);
            } else {
                throw new \Exception(trans('errors.Unauthorized'), 403);
            }
        }
    }

    public function createContact($requestData, $entity, $user)
    {
        $contact = Contact::create($requestData);
        if ($requestData['types'] ?? []) {
            $contact->types()->sync($requestData['types']);
        }

        if ($requestData['entity']) {
            $contact->entities()->syncWithoutDetaching([$entity->id]);
        }
        if (isset($requestData['languages'])) {
            $contact->languages()->syncWithoutDetaching($requestData['languages']);
        }

        // Assign user to the contact
        $contact->users()->attach(
            $user->id,
            [
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return $contact;
    }

    public function updateContact($contact, $requestData, $authUser, $entity, $user)
    {
        // Validate UpdateContactRequest
        $updateRequest = new UpdateContactRequest();
        $mergedData = array_merge($requestData, ['uuid' => $contact->uuid]);
        $updateRequest->merge($mergedData);
        $updateRequest->setUser($authUser);
        $updateRequest->setContainer(app())->setRedirector(app('redirect'));
        $updateRequest->validateResolved();

        // Access module settings and field restrictions
        $moduleSettings = $updateRequest->getModuleSettings();
        $fieldRestrictions = $updateRequest->getFieldRestrictions();

        $contactUpdateService = new ContactUpdateService();
        $updatedData = $contactUpdateService->applyFieldRestrictions($updateRequest, $contact, $entity->id, $fieldRestrictions);

        $firstName = $updatedData['first_name'] ?? null;
        $lastName = $updatedData['last_name'] ?? null;
        $fullName = trim("$firstName $lastName");
        if (
            ($firstName || $lastName) &&
            !($authUser->hasPermissionTo('Contacts Edit Level 6', $entity->id) || $authUser->hasPermissionTo('Contacts Edit Level 5', $entity->id))
            && ($contact->created_by_id != $authUser->id)

        ) {
            $existingFirstName = $contact->first_name ?? '';
            $existingLastName = $contact->last_name ?? '';
            $existingFullName = trim("$existingFirstName $existingLastName");
            if ($fullName !== $existingFullName) {
                $name = Name::updateOrCreate(
                    ['created_by_id' => $authUser->id],
                    [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'name' => $firstName . ' ' . $lastName,
                        'nameable_id' => $contact->id,
                        'nameable_type' => Contact::class,
                    ]
                );


                unset($updatedData['first_name']);
                unset($updatedData['last_name']);
                unset($updatedData['name']);
            }
        }
        $contact->entities()->syncWithoutDetaching([$entity->id]);
        $contact->users()->syncWithoutDetaching([$user->id]);
        if (isset($requestData['languages'])) {
            $contact->languages()->sync($requestData['languages']);
        }

        if ($updatedData['types'] ?? null) {
            $contact->types()->sync($updatedData['types']);
        }

        $contact->update($updatedData);

        return $contact;
    }
}
