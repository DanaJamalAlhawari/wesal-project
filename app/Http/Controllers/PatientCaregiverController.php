<?php

namespace App\Http\Controllers;

use App\Models\PatientCaregiver;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientCaregiverController extends Controller
{
    // Display all caregiver authorizations
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',
            'patient_id' => 'nullable|integer|exists:patients,id',
            'caregiver_id' => 'nullable|integer|exists:users,id',
            'access_level' => 'nullable|in:basic,limited,full',
            'is_active' => 'nullable|boolean',
            'can_invite_members' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = PatientCaregiver::query()
            ->with($this->relationships());

        // Search
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->whereHas('patient', function ($p) use ($search) {

                    $p->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere(
                          'medical_record_number',
                          'like',
                          "%{$search}%"
                      );

                })->orWhereHas('caregiver', function ($c) use ($search) {

                    $c->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");

                })->orWhere(
                    'relationship',
                    'like',
                    "%{$search}%"
                );
            });
        }

        // Filters
        foreach ([
            'patient_id',
            'caregiver_id',
            'access_level',
            'can_invite_members',
        ] as $field) {

            if ($request->filled($field)) {
                $query->where($field, $validated[$field]);
            }
        }

        // Filter by authorization status
        if ($request->filled('is_active')) {

            $query->where(
                'is_active',
                $request->boolean('is_active')
            );
        }

        $caregivers = $query
            ->orderBy('id', 'desc')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        $caregivers->through(function ($link) {
            return $this->formatLink($link);
        });

        return response()->json([
            'success' => true,
            'message' => 'Caregiver authorizations retrieved successfully.',
            'patient_caregivers' => $caregivers,
        ], 200);
    }

    // Create a caregiver authorization
    public function store(Request $request)
    {
        $validated = $request->validate([

            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id')
                    ->whereNull('deleted_at'),
            ],

            'caregiver_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'caregiver')
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],

            'relationship' =>
                'required|string|max:50',

            'access_level' =>
                'sometimes|in:basic,limited,full',

            'can_invite_members' =>
                'sometimes|boolean',

            'valid_from' =>
                'nullable|date',

            'valid_until' =>
                'nullable|date|after:now',
        ]);

        return DB::transaction(function () use (
            $request,
            $validated
        ) {

            // Lock patient
            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($validated['patient_id']);

            // Validate caregiver account
            $caregiver = User::query()
                ->where('role', 'caregiver')
                ->where('status', 'active')
                ->lockForUpdate()
                ->findOrFail($validated['caregiver_id']);

            // Prevent duplicate authorization
            $existingLink = PatientCaregiver::query()
                ->where('patient_id', $patient->id)
                ->where('caregiver_id', $caregiver->id)
                ->exists();

            if ($existingLink) {
                return response()->json([
                    'success' => false,
                    'message' => 'This caregiver is already linked to the patient. Update the existing authorization instead.',
                ], 409);
            }

            $validFrom = $validated['valid_from'] ?? now();

            $validUntil = $validated['valid_until'] ?? null;

            $this->validateDates(
                $validFrom,
                $validUntil
            );

            // Create authorization
            $canInviteMembers =
                $validated['can_invite_members'] ?? false;

            if ($canInviteMembers) {
                $firstCaregiverLinkExists = PatientCaregiver::query()
                    ->where('patient_id', $patient->id)
                    ->exists();

                if ($firstCaregiverLinkExists) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Only the first caregiver linked to a patient can be allowed to invite other members.',
                    ], 422);
                }
            }

            $link = PatientCaregiver::create([
                'patient_id' => $patient->id,
                'caregiver_id' => $caregiver->id,
                'authorized_by' => $request->user()->id,

                'relationship' =>
                    $validated['relationship'],

                'access_level' =>
                    $validated['access_level'] ?? 'basic',

                'valid_from' => $validFrom,
                'valid_until' => $validUntil,
                'is_active' => true,
                'can_invite_members' => $canInviteMembers,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Caregiver authorization created successfully.',
                'patient_caregiver' => $this->formatLink(
                    $link->load($this->relationships())
                ),
            ], 201);

        }, 3);
    }

    // Display specific authorization
    public function show(PatientCaregiver $patientCaregiver)
    {
        $patientCaregiver->load(
            $this->relationships()
        );

        return response()->json([
            'success' => true,
            'patient_caregiver' =>
                $this->formatLink($patientCaregiver),
        ], 200);
    }

    // Update caregiver authorization
    public function update(
        Request $request,
        PatientCaregiver $patientCaregiver
    ) {
        $validated = $request->validate([

            'relationship' =>
                'sometimes|required|string|max:50',

            'access_level' =>
                'sometimes|required|in:basic,limited,full',

            'valid_from' =>
                'sometimes|nullable|date',

            'valid_until' =>
                'sometimes|nullable|date',

            'is_active' =>
                'sometimes|required|boolean',

            'can_invite_members' =>
                'sometimes|required|boolean',
        ]);

        return DB::transaction(function () use (
            $request,
            $patientCaregiver,
            $validated
        ) {

            $patientCaregiver = PatientCaregiver::query()
                ->lockForUpdate()
                ->findOrFail($patientCaregiver->id);

            // Merge existing and updated values
            $data = array_replace(
                $patientCaregiver->getAttributes(),
                $validated
            );

            $this->validateDates(
                $data['valid_from'] ?? null,
                $data['valid_until'] ?? null
            );

            // Check authorization before activation
            if ((bool) $data['is_active']) {

                $patientExists = Patient::query()
                    ->whereKey($patientCaregiver->patient_id)
                    ->exists();

                $caregiverExists = User::query()
                    ->whereKey($patientCaregiver->caregiver_id)
                    ->where('role', 'caregiver')
                    ->where('status', 'active')
                    ->exists();

                if (!$patientExists || !$caregiverExists) {

                    throw ValidationException::withMessages([
                        'is_active' => [
                            'The patient or caregiver account is not valid.'
                        ],
                    ]);
                }

                if (
                    !empty($data['valid_until']) &&
                    Carbon::parse($data['valid_until'])->isPast()
                ) {

                    throw ValidationException::withMessages([
                        'valid_until' => [
                            'An active authorization cannot have an expired end date.'
                        ],
                    ]);
                }
            }

            if (!empty($validated['can_invite_members'])) {
                $firstLinkId = PatientCaregiver::query()
                    ->where('patient_id', $patientCaregiver->patient_id)
                    ->min('id');

                if ((int) $firstLinkId !== (int) $patientCaregiver->id) {
                    throw ValidationException::withMessages([
                        'can_invite_members' => [
                            'Only the first caregiver linked to a patient can be allowed to invite other members.',
                        ],
                    ]);
                }
            }

            // Record the admin who modified authorization
            $validated['authorized_by'] =
                $request->user()->id;

            $patientCaregiver->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Caregiver authorization updated successfully.',
                'patient_caregiver' => $this->formatLink(
                    $patientCaregiver->fresh()
                        ->load($this->relationships())
                ),
            ], 200);

        }, 3);
    }

    // Revoke authorization without deleting history
    public function destroy(
        PatientCaregiver $patientCaregiver
    ) {
        $patientCaregiver->update([
            'is_active' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Caregiver authorization revoked successfully.',
        ], 200);
    }

    // Validate authorization dates
    private function validateDates(
        $validFrom,
        $validUntil
    ): void {

        if (
            $validFrom !== null &&
            $validUntil !== null &&
            Carbon::parse($validUntil)
                ->lte(Carbon::parse($validFrom))
        ) {

            throw ValidationException::withMessages([
                'valid_until' => [
                    'The end date must be after the start date.'
                ],
            ]);
        }
    }

    // Load administrative relationships only
    private function relationships(): array
    {
        return [

            'patient' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'medical_record_number',
                    'deleted_at'
                ),

            'caregiver' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name',
                    'email',
                    'role',
                    'status',
                    'deleted_at'
                ),

            'authorizedBy' => fn ($q) => $q->withTrashed()
                ->select(
                    'id',
                    'first_name',
                    'last_name'
                ),
        ];
    }

    // Add calculated authorization status
    private function formatLink(
        PatientCaregiver $link
    ): PatientCaregiver {

        $validAuthorization =
            $link->isAuthorizationValid()

            && $link->patient !== null
            && !$link->patient->trashed()

            && $link->caregiver !== null
            && !$link->caregiver->trashed()

            && $link->caregiver->role === 'caregiver'
            && $link->caregiver->status === 'active';

        $link->setAttribute(
            'authorization_valid',
            $validAuthorization
        );

        return $link;
    }
}
