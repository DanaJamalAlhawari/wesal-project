<?php

namespace App\Http\Controllers;

use App\Models\NurseShift;
use App\Models\User;
use App\Services\ShiftSheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NurseShiftController extends Controller
{
    public function index()
    {
        return response()->json(['shifts' => NurseShift::with('nurse:id,first_name,last_name,email', 'department:id,name')->orderByDesc('starts_at')->paginate(100)]);
    }

    public function store(Request $request)
    {
        return DB::transaction(function () use ($request) {
            return response()->json(['shift' => $this->saveShift($request->all(), $request->user()->id)], 201);
        });
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|max:2048|extensions:csv,xlsx']);
        $rows = ShiftSheetReader::read($request->file('file'));
        return DB::transaction(function () use ($rows, $request) {
            $ids = [];
            foreach ($rows as $index => $row) {
                $nurse = User::where('email', $row['nurse_email'])->where('role', 'nurse')->where('status', 'active')->first();
                if (!$nurse) throw ValidationException::withMessages(['file' => 'Row '.($index + 2).': active nurse email not found.']);
                try { $shift = $this->saveShift([...$row, 'nurse_id' => $nurse->id], $request->user()->id); }
                catch (ValidationException $e) { throw ValidationException::withMessages(['file' => 'Row '.($index + 2).': '.implode(' ', \Illuminate\Support\Arr::flatten($e->errors()))]); }
                $ids[] = $shift->id;
            }
            return response()->json(['success' => true, 'shift_ids' => $ids, 'count' => count($ids)], 201);
        });
    }

    private function saveShift(array $input, int $adminId): NurseShift
    {
        $data = Validator::make($input, [
            'nurse_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'nurse')->where('status', 'active')->whereNull('deleted_at')],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at',
        ])->validate();
        User::whereKey($data['nurse_id'])->lockForUpdate()->firstOrFail();
        $data['starts_at'] = \Carbon\Carbon::parse($data['starts_at'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        $data['ends_at'] = \Carbon\Carbon::parse($data['ends_at'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        $existing = NurseShift::where('nurse_id', $data['nurse_id'])->where('department_id', $data['department_id'])
            ->where('starts_at', $data['starts_at'])->where('ends_at', $data['ends_at'])->where('is_active', true)->first();
        if ($existing) return $existing;
        if (NurseShift::where('nurse_id', $data['nurse_id'])->where('is_active', true)
            ->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists()) {
            throw ValidationException::withMessages(['starts_at' => 'This nurse has an overlapping shift.']);
        }
        return NurseShift::create([...$data, 'created_by' => $adminId, 'is_active' => true]);
    }

    public function deactivate(NurseShift $nurseShift)
    {
        $nurseShift->update(['is_active' => false]);
        return response()->json(['success' => true]);
    }

    public function template()
    {
        return response("nurse_email,department_id,starts_at,ends_at\nnurse@wisal.test,1,2026-12-28 08:00:00,2026-12-28 16:00:00\n", 200,
            ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="nurse-shifts-template.csv"']);
    }
}
