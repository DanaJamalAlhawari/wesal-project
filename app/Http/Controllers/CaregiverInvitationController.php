<?php

namespace App\Http\Controllers;

use App\Models\CaregiverInvitation;
use App\Models\Patient;
use App\Models\PatientCaregiver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CaregiverInvitationController extends Controller
{
    public function index(Request $request, Patient $patient)
    {
        if (!$this->canInvite($request->user(), $patient)) {
            return $this->forbidden();
        }

        $invitations = $patient->caregiverInvitations()
            ->with('invitedBy:id,first_name,last_name,email')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'invitations' => $invitations,
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        $user = $request->user();

        if (!$this->canInvite($user, $patient)) {
            return $this->forbidden();
        }

        $data = $request->validate([
            'email' => 'required|email|max:255',
            'relationship' => 'required|string|max:50',
            'access_level' => 'sometimes|in:basic,limited,full',
        ]);

        $email = strtolower($data['email']);

        // A caregiver cannot give a new member more access than they have.
        if (!$user->isAdmin()) {
            $link = PatientCaregiver::where('patient_id', $patient->id)
                ->where('caregiver_id', $user->id)->firstOrFail();
            $levels = ['basic' => 1, 'limited' => 2, 'full' => 3];
            if ($levels[$data['access_level'] ?? 'limited'] > $levels[$link->access_level]) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot grant more access than your own authorization.',
                ], 403);
            }
        }

        $existingUser = User::withTrashed()
            ->where('email', $email)
            ->first();

        if ($existingUser && (
            $existingUser->trashed()
            || $existingUser->role !== 'caregiver'
            || $existingUser->status !== 'active'
        )) {
            return response()->json([
                'success' => false,
                'message' => 'This email belongs to an account that cannot accept a caregiver invitation.',
            ], 409);
        }

        if ($existingUser && $patient->caregiverLinks()
            ->where('caregiver_id', $existingUser->id)
            ->where('is_active', true)
            ->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This person already has access to the patient.',
            ], 409);
        }

        $pendingInviteExists = $patient->caregiverInvitations()
            ->where('invited_email', $email)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->exists();

        if ($pendingInviteExists) {
            return response()->json([
                'success' => false,
                'message' => 'A valid invitation for this email already exists.',
            ], 409);
        }

        $token = Str::random(64);

        $invitation = CaregiverInvitation::create([
            'patient_id' => $patient->id,
            'invited_by' => $user->id,
            'invited_email' => $email,
            'relationship' => $data['relationship'],
            'access_level' => $data['access_level'] ?? 'limited',
            'token_hash' => hash('sha256', $token),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invitation created. Share the link with the invited person.',
            'invitation' => $invitation,
            'invitation_url' => url(
                '/api/caregiver-invitations/' . $token . '/accept'
            ),
        ], 201);
    }

    public function accept(Request $request, string $token)
    {
        if (!preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return $this->invalidInvitation();
        }

        return DB::transaction(function () use ($request, $token) {
            $invitation = CaregiverInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (!$invitation || $invitation->status !== 'pending') {
                return $this->invalidInvitation();
            }

            if (!$invitation->patient()->exists()) {
                return $this->invalidInvitation();
            }

            if ($invitation->expires_at->isPast()) {
                $invitation->update(['status' => 'expired']);

                return response()->json([
                    'success' => false,
                    'message' => 'This invitation has expired.',
                ], 410);
            }

            if (!$this->inviterStillAuthorized($invitation)) {
                $invitation->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'This invitation is no longer valid.',
                ], 410);
            }

            $user = User::withTrashed()
                ->where('email', $invitation->invited_email)
                ->lockForUpdate()
                ->first();

            if ($user) {
                if ($user->trashed() || $user->role !== 'caregiver' || $user->status !== 'active') {
                    return response()->json([
                        'success' => false,
                        'message' => 'This account cannot accept the invitation.',
                    ], 409);
                }

                $credentials = $request->validate([
                    'password' => 'required|string|max:255',
                ]);

                if (!Hash::check($credentials['password'], $user->password)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The account password is incorrect.',
                    ], 422);
                }
            } else {
                $credentials = $request->validate([
                    'first_name' => 'required|string|max:100',
                    'last_name' => 'required|string|max:100',
                    'password' => 'required|string|min:8|max:72|confirmed',
                ]);

                $user = new User();
                $user->first_name = $credentials['first_name'];
                $user->last_name = $credentials['last_name'];
                $user->email = $invitation->invited_email;
                $user->password = Hash::make($credentials['password']);
                $user->role = 'caregiver';
                $user->status = 'active';
                $user->preferred_language = 'en';
                $user->save();
            }

            $link = PatientCaregiver::query()
                ->where('patient_id', $invitation->patient_id)
                ->where('caregiver_id', $user->id)
                ->first();

            $linkData = [
                'authorized_by' => $invitation->invited_by,
                'relationship' => $invitation->relationship,
                'access_level' => $invitation->access_level,
                'valid_from' => now(),
                'valid_until' => null,
                'is_active' => true,
                'can_invite_members' => false,
            ];

            if ($link) {
                if ($link->isAuthorizationValid()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This person already has access to the patient.',
                    ], 409);
                }

                $link->update($linkData);
            } else {
                $link = PatientCaregiver::create(array_merge(
                    $linkData,
                    [
                        'patient_id' => $invitation->patient_id,
                        'caregiver_id' => $user->id,
                    ]
                ));
            }

            $invitation->update([
                'status' => 'accepted',
                'accepted_at' => now(),
                'accepted_by' => $user->id,
                'patient_caregiver_id' => $link->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Invitation accepted. You can now log in to your caregiver account.',
                'user' => $user->only(['id', 'first_name', 'last_name', 'email', 'role']),
                'patient_caregiver' => $link,
            ], 201);
        }, 3);
    }

    public function revoke(Request $request, CaregiverInvitation $invitation)
    {
        $user = $request->user();

        if (!$invitation->patient || !$this->canInvite($user, $invitation->patient)) {
            return $this->forbidden();
        }

        if ($invitation->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending invitations can be revoked.',
            ], 409);
        }

        $invitation->update([
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invitation revoked.',
        ]);
    }

    private function canInvite(User $user, Patient $patient): bool
    {
        if (!$user->isActive()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->isCaregiver()) {
            return false;
        }

        $link = PatientCaregiver::query()
            ->where('patient_id', $patient->id)
            ->where('caregiver_id', $user->id)
            ->where('is_active', true)
            ->where('can_invite_members', true)
            ->first();

        return $link !== null && $link->isAuthorizationValid();
    }

    private function inviterStillAuthorized(CaregiverInvitation $invitation): bool
    {
        $inviter = $invitation->invitedBy;

        if (!$inviter || !$inviter->isActive()) {
            return false;
        }

        if ($inviter->isAdmin()) {
            return true;
        }

        if (!$inviter->isCaregiver()) {
            return false;
        }

        $link = PatientCaregiver::query()
            ->where('patient_id', $invitation->patient_id)
            ->where('caregiver_id', $inviter->id)
            ->where('is_active', true)
            ->where('can_invite_members', true)
            ->first();

        $levels = ['basic' => 1, 'limited' => 2, 'full' => 3];
        return $link !== null && $link->isAuthorizationValid()
            && ($levels[$link->access_level] ?? 0) >= ($levels[$invitation->access_level] ?? 4);
    }

    private function forbidden()
    {
        return response()->json([
            'success' => false,
            'message' => 'You are not allowed to invite caregivers for this patient.',
        ], 403);
    }

    private function invalidInvitation()
    {
        return response()->json([
            'success' => false,
            'message' => 'This invitation is invalid or has already been used.',
        ], 404);
    }
}
