<?php

namespace App\Http\Controllers;

use App\Models\FamilyAccessCode;
use App\Models\FamilyMember;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FamilyAccessController extends Controller
{
    // The frontend can use this list directly for the relationship dropdown.
    private const RELATIONSHIPS = [
        'mother' => ['en' => 'Mother', 'ar' => 'الأم'],
        'father' => ['en' => 'Father', 'ar' => 'الأب'],
        'son' => ['en' => 'Son', 'ar' => 'الابن'],
        'daughter' => ['en' => 'Daughter', 'ar' => 'الابنة'],
        'brother' => ['en' => 'Brother', 'ar' => 'الأخ'],
        'sister' => ['en' => 'Sister', 'ar' => 'الأخت'],
        'husband' => ['en' => 'Husband', 'ar' => 'الزوج'],
        'wife' => ['en' => 'Wife', 'ar' => 'الزوجة'],
        'grandfather' => ['en' => 'Grandfather', 'ar' => 'الجد'],
        'grandmother' => ['en' => 'Grandmother', 'ar' => 'الجدة'],
        'grandson' => ['en' => 'Grandson', 'ar' => 'الحفيد'],
        'granddaughter' => ['en' => 'Granddaughter', 'ar' => 'الحفيدة'],
        'uncle' => ['en' => 'Uncle', 'ar' => 'العم أو الخال'],
        'aunt' => ['en' => 'Aunt', 'ar' => 'العمة أو الخالة'],
        'cousin' => ['en' => 'Cousin', 'ar' => 'ابن أو ابنة العم أو الخال'],
        'friend' => ['en' => 'Friend', 'ar' => 'صديق أو صديقة'],
        'other' => ['en' => 'Other', 'ar' => 'أخرى'],
    ];

    public function relationships()
    {
        $options = [];
        foreach (self::RELATIONSHIPS as $value => $labels) {
            $options[] = ['value' => $value, 'label_en' => $labels['en'], 'label_ar' => $labels['ar']];
        }
        return response()->json(['success' => true, 'relationships' => $options]);
    }

    // Admin creates or replaces the patient's shared code. It is returned once.
    public function issueCode(Request $request, Patient $patient)
    {
        return DB::transaction(function () use ($request, $patient) {
            Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $access = FamilyAccessCode::where('patient_id', $patient->id)->first();
            $code = strtoupper(Str::random(12));
            $access = FamilyAccessCode::updateOrCreate(['patient_id' => $patient->id], [
                'code_hash' => hash('sha256', $code),
                'version' => ($access?->version ?? 0) + 1,
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);
            foreach (FamilyMember::where('patient_id', $patient->id)->get() as $member) {
                $member->tokens()->delete();
            }
            return response()->json(['success' => true, 'code' => $code, 'patient_id' => $patient->id,
                'message' => 'Share this code with the family. Previous codes and sessions no longer work.']);
        });
    }

    public function revokeCode(Patient $patient)
    {
        return DB::transaction(function () use ($patient) {
            Patient::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            FamilyAccessCode::where('patient_id', $patient->id)->lockForUpdate()->first()?->update(['is_active' => false]);
            foreach (FamilyMember::where('patient_id', $patient->id)->get() as $member) {
                $member->tokens()->delete();
            }
            return response()->json(['success' => true, 'message' => 'Family code and sessions revoked.']);
        });
    }

    // First join and returning login use exactly the same name + shared code flow.
    public function join(Request $request)
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => preg_replace('/\s+/u', ' ', trim($request->input('name')))]);
        }
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|regex:/^[A-Z0-9]{12}$/',
            'relationship' => ['required', Rule::in(array_keys(self::RELATIONSHIPS))],
            'relationship_other' => 'exclude_unless:relationship,other|required|string|max:100',
            'patient_id' => 'sometimes|integer|min:1',
        ]);

        return DB::transaction(function () use ($data) {
            $access = FamilyAccessCode::where('code_hash', hash('sha256', $data['code']))
                ->lockForUpdate()->first();
            if (!$access || !$access->is_active || !$access->patient()->exists()) {
                return response()->json(['message' => 'The family code is invalid or inactive.'], 422);
            }
            if (isset($data['patient_id']) && (int) $data['patient_id'] !== (int) $access->patient_id) {
                return response()->json(['message' => 'The code does not belong to this patient.'], 422);
            }
            $name = mb_strtolower($data['name']);
            $member = FamilyMember::where('patient_id', $access->patient_id)
                ->where('normalized_name', $name)->first();

            if ($member && (!$member->is_active || $member->relationship !== $data['relationship']
                || $member->relationship_other !== ($data['relationship_other'] ?? null))) {
                return response()->json(['message' => 'This name is already registered with different details or is inactive. Use a distinct full name or contact Admin.'], 409);
            }
            if (!$member) {
                $member = FamilyMember::create([
                    'patient_id' => $access->patient_id, 'name' => $data['name'], 'normalized_name' => $name,
                    'relationship' => $data['relationship'], 'relationship_other' => $data['relationship_other'] ?? null,
                    'code_version' => $access->version, 'is_active' => true,
                ]);
            } elseif ($member->code_version !== $access->version) {
                $member->tokens()->delete();
                $member->update(['code_version' => $access->version]);
            }

            $token = $member->createToken('family-session', ['family'], now()->addHours(8))->plainTextToken;
            return response()->json(['success' => true, 'token' => $token, 'token_type' => 'Bearer',
                'member' => $member, 'patient' => $access->patient->only(['id', 'first_name', 'last_name'])]);
        });
    }

    // The logged-in patient sees only their own family's names.
    public function patientFamily(Request $request)
    {
        $patient = Patient::where('user_id', $request->user()->id)->firstOrFail();
        return response()->json([
            'success' => true,
            'patient' => $patient->only(['id', 'first_name', 'last_name']),
            'code_active' => FamilyAccessCode::where('patient_id', $patient->id)->where('is_active', true)->exists(),
            'members' => FamilyMember::where('patient_id', $patient->id)->where('is_active', true)
                ->select('id', 'name', 'relationship', 'relationship_other')->orderBy('name')->get(),
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json(['success' => true, 'member' => $request->user(),
            'patient' => $request->user()->patient->only(['id', 'first_name', 'last_name'])]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true]);
    }

    public function members(Patient $patient)
    {
        return response()->json(['success' => true, 'members' => FamilyMember::where('patient_id', $patient->id)->paginate(15)]);
    }

    public function deactivateMember(FamilyMember $familyMember)
    {
        DB::transaction(function () use ($familyMember) {
            $familyMember->update(['is_active' => false]);
            $familyMember->tokens()->delete();
        });
        return response()->json(['success' => true]);
    }
}
