<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class ProfilingController extends Controller
{
    // START USERS
    public function users_active(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->leftJoin('user_roles', 'users.usr_id', '=', 'user_roles.usr_id')
            ->leftJoin('roles', 'user_roles.rol_id', '=', 'roles.rol_id')
            ->where('users.usr_id', '!=', '1')
            ->whereIn('users.utyp_id', [1, 2])
            ->where('users.usr_active', '=', '1')
            ->select(
                'users.usr_id',
                'users.usr_uuid',
                'users.usr_last_name',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_active',
                DB::raw('GROUP_CONCAT(CASE WHEN user_roles.url_active = 1 THEN roles.rol_name END ORDER BY roles.rol_name SEPARATOR ", ") as roles')
            )
            ->groupBy(
                'users.usr_id',
                'users.usr_uuid',
                'users.usr_last_name',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_active'
            )
            ->orderBy('users.usr_last_name')
            ->orderBy('users.usr_first_name');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $users = $query->paginate(150);

        $roles = DB::table('roles')
            ->select('rol_id', 'rol_name', 'rol_description')
            ->where('rol_id', '!=', 1)
            ->where('rol_active', 1);

        if (session('SUPERADMIN') == '1') {
            // Super Admin can see all roles
        } elseif (session('ADMIN') == '1') {
            // Admin can see all roles except Super Admin
            $roles->where('rol_id', '!=', 1);
        } elseif (session('MANAGER') == '1') {
            // Manager can see Manager and lower roles
            $roles->whereNotIn('rol_id', [1, 2]);
        } else {
            // Other users can only see roles lower than Manager
            $roles->whereNotIn('rol_id', [1, 2]);
        }

        $roles = $roles->get();

        $regions = DB::table('location_regions')
            ->where('reg_active', 1)
            ->orderBy('reg_name')
            ->get(['reg_id', 'reg_name']);

        return view('admin.profiling.users.active', compact('users', 'search', 'roles', 'regions'));
    }

    public function users_deleted(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->leftJoin('user_roles', 'users.usr_id', '=', 'user_roles.usr_id')
            ->leftJoin('roles', 'user_roles.rol_id', '=', 'roles.rol_id')
            ->where('users.usr_id', '!=', '1')
            ->whereIn('users.utyp_id', [1, 2])
            ->where('users.usr_active', '=', '0')
            ->select(
                'users.usr_id',
                'users.usr_uuid',
                'users.usr_last_name',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_active',
                DB::raw('GROUP_CONCAT(CASE WHEN user_roles.url_active = 1 THEN roles.rol_name END ORDER BY roles.rol_name SEPARATOR ", ") as roles')
            )
            ->groupBy(
                'users.usr_id',
                'users.usr_uuid',
                'users.usr_last_name',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_active'
            )
            ->orderBy('users.usr_last_name')
            ->orderBy('users.usr_first_name');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $users = $query->paginate(150);

        $roles = DB::table('roles')
            ->select('rol_id', 'rol_name', 'rol_description')
            ->where('rol_active', 1)
            ->where('rol_id', '!=', 1)
            ->get();

        $regions = DB::table('location_regions')
            ->where('reg_active', 1)
            ->orderBy('reg_name')
            ->get(['reg_id', 'reg_name']);

        return view('admin.profiling.users.deleted', compact('users', 'search', 'roles', 'regions'));
    }

    public function users_add(Request $request)
    {
        $request->validate([
            'usr_first_name' => 'required|string|max:255',
            'usr_middle_name' => 'nullable|string|max:255',
            'usr_last_name' => 'required|string|max:255',
            'usr_email' => 'required|email|max:255|unique:users,usr_email',
            'usr_mobile' => 'nullable|string|max:20',

            // address validation
            'street' => 'nullable|string|max:255',
            'region' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'municipality' => 'nullable|string|max:100',
            'barangay' => 'nullable|string|max:100',
        ]);

        $code = '123456';

        DB::beginTransaction();

        // Insert user
        $usr_id = DB::table('users')->insertGetId([
            'usr_uuid' => generateuuid(),
            'utyp_id' => 1,
            'usr_first_name' => strtoupper($request->usr_first_name),
            'usr_middle_name' => $request->usr_middle_name ? strtoupper($request->usr_middle_name) : null,
            'usr_last_name' => strtoupper($request->usr_last_name),
            'usr_email' => $request->usr_email,
            'usr_mobile' => $request->usr_mobile ?: null,
            'usr_password' => md5($code),
            'usr_code' => $code,
            'usr_date_created' => Carbon::now(),
            'usr_created_by' => session('usr_id'),
            'usr_active' => 1
        ]);

        // Insert address (if any field is filled)
        if ($request->street || $request->barangay || $request->municipality || $request->province || $request->region) {
            DB::table('user_addresses')->insert([
                'uadd_uuid' => generateuuid(),
                'usr_id' => $usr_id,
                'add_id' => 1,
                'uadd_street' => normalizeAddressStreet($request->street),
                'uadd_barangay' => strtoupper($request->barangay),
                'uadd_city' => strtoupper($request->municipality),
                'uadd_province' => strtoupper($request->province),
                'uadd_region' => strtoupper($request->region),
                'uadd_active' => 1,
            ]);
        }

        DB::commit();

        return back()->with('successMessage', 'The user has been created and the password has been set to 123456.');
    }

    public function users_import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');

        if (!$handle) {
            return back()->with('errorMessage', 'Unable to read the uploaded file.');
        }

        $code = '123456';
        $rowNumber = 0;
        $imported = 0;
        $skipped = [];

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // Strip UTF-8 BOM (Excel adds it) so the header check works
                if ($rowNumber === 1 && isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
                }

                // Skip header row
                if ($rowNumber === 1 && strtolower(trim($row[0] ?? '')) === 'first name') {
                    continue;
                }

                // Skip completely blank rows
                if (empty(array_filter($row, fn($v) => trim((string) $v) !== ''))) {
                    continue;
                }

                $firstName = trim($row[0] ?? '');
                $middleName = trim($row[1] ?? '');
                $lastName = trim($row[2] ?? '');
                $email = trim($row[3] ?? '');
                $mobile = trim($row[4] ?? '');

                // Required fields
                if ($firstName === '' || $lastName === '' || $email === '') {
                    $skipped[] = "Row $rowNumber: missing required field(s).";
                    continue;
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped[] = "Row $rowNumber: invalid email ($email).";
                    continue;
                }

                // Clean mobile: digits only, drop leading 0 if 11 digits, cap at 10
                $mobile = preg_replace('/\D/', '', $mobile);
                if (strlen($mobile) == 11) {
                    $mobile = substr($mobile, 1);
                }
                $mobile = substr($mobile, 0, 10);

                // Skip if email and/or mobile already exists
                $emailExists = DB::table('users')->where('usr_email', $email)->exists();
                $mobileExists = $mobile !== '' && DB::table('users')->where('usr_mobile', $mobile)->exists();

                if ($emailExists || $mobileExists) {
                    $reason = $emailExists && $mobileExists
                        ? "email ($email) and mobile ($mobile) already exist"
                        : ($emailExists ? "email already exists ($email)" : "mobile already exists ($mobile)");
                    $skipped[] = "Row $rowNumber: $reason.";
                    continue;
                }

                DB::table('users')->insert([
                    'usr_uuid' => generateuuid(),
                    'utyp_id' => 1,
                    'usr_first_name' => strtoupper($firstName),
                    'usr_middle_name' => $middleName !== '' ? strtoupper($middleName) : null,
                    'usr_last_name' => strtoupper($lastName),
                    'usr_email' => $email,
                    'usr_mobile' => $mobile !== '' ? $mobile : null,
                    'usr_password' => md5($code),
                    'usr_code' => $code,
                    'usr_date_created' => Carbon::now(),
                    'usr_created_by' => session('usr_id'),
                    'usr_active' => 1,
                ]);

                $imported++;
            }

            fclose($handle);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            return back()->with('errorMessage', 'Import failed: ' . $e->getMessage());
        }

        $message = "$imported user(s) imported successfully. Default password is 123456.";
        if (!empty($skipped)) {
            $message .= ' ' . count($skipped) . ' row(s) skipped — ' . implode(' | ', array_slice($skipped, 0, 10));
            if (count($skipped) > 10) {
                $message .= ' | ...and ' . (count($skipped) - 10) . ' more.';
            }
        }

        return back()->with('successMessage', $message);
    }

    public function users_update_user(Request $request, $usr_id)
    {
        $request->validate([
            'roles' => 'array',
            'roles.*' => 'exists:roles,rol_id',
        ]);

        $selectedRoles = $request->roles ?? [];

        // Get the user's first and last name
        $user = DB::table('users')
            ->where('usr_id', $usr_id)
            ->select('usr_first_name', 'usr_last_name')
            ->first();

        if (!$user) {
            alert()->error('Error', 'User not found.');
            return redirect()->back();
        }

        // Get all current roles of the user
        $existingRoles = DB::table('user_roles')
            ->where('usr_id', $usr_id)
            ->pluck('rol_id')
            ->toArray();

        // Fetch old active roles (before update)
        $oldRoles = DB::table('roles')
            ->whereIn('rol_id', DB::table('user_roles')
                ->where('usr_id', $usr_id)
                ->where('url_active', 1)
                ->pluck('rol_id'))
            ->pluck('rol_name')
            ->toArray();

        // Step 1: Update or deactivate existing roles
        foreach ($existingRoles as $rol_id) {
            $isActive = in_array($rol_id, $selectedRoles) ? 1 : 0;

            DB::table('user_roles')
                ->where('usr_id', $usr_id)
                ->where('rol_id', $rol_id)
                ->update(['url_active' => $isActive]);
        }

        // Step 2: Insert new roles (those in selectedRoles but not in existingRoles)
        $newRolesToInsert = array_diff($selectedRoles, $existingRoles);
        foreach ($newRolesToInsert as $rol_id) {
            DB::table('user_roles')->insert([
                'usr_id' => $usr_id,
                'rol_id' => $rol_id,
                'url_active' => 1,
            ]);
        }

        // Fetch new active roles (after update)
        $newRoles = DB::table('roles')
            ->whereIn('rol_id', DB::table('user_roles')
                ->where('usr_id', $usr_id)
                ->where('url_active', 1)
                ->pluck('rol_id'))
            ->pluck('rol_name')
            ->toArray();

        // Log user activity
        logUserActivity(
            'Manage Users',
            'Updated user ' . $user->usr_last_name . ', ' . $user->usr_first_name .
            ' - Roles FROM [' . implode(', ', $oldRoles) . '] TO [' . implode(', ', $newRoles) . ']'
        );

        alert()->success('Success', 'User updated successfully.');
        return redirect()->back();
    }

    public function users_reset_password(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->first();

        if (!$user) {
            alert()->error('User not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_password' => md5('123456'),
                'usr_code' => '123456',
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id')
            ]);

        logUserActivity('Manage Users', 'Reset password for user ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', 'Password has been reset to 123456.');
        return redirect()->back();
    }

    public function users_delete(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->first();

        if (!$user) {
            alert()->error('User not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
                'usr_active' => 0
            ]);

        logUserActivity('Manage Users', 'Deleted user ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', 'User has been deleted.');
        return redirect()->back();
    }

    public function users_restore(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->first();

        if (!$user) {
            alert()->error('User not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
                'usr_active' => 1
            ]);

        logUserActivity('Manage Users', 'Restored user ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', 'User has been restored.');
        return redirect()->back();
    }
    // END USERS

    // START BOARD OF MEMBERS
    public function boards_active(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->leftJoin('positions', 'users.pos_id', '=', 'positions.pos_id')
            ->leftJoin('user_addresses', function ($join) {
                $join->on('user_addresses.usr_id', '=', 'users.usr_id')
                    ->whereRaw('user_addresses.uadd_id = (
                    SELECT ua.uadd_id
                    FROM user_addresses ua
                    WHERE ua.usr_id = users.usr_id
                    AND ua.uadd_active = 1
                    ORDER BY ua.uadd_date_created DESC, ua.uadd_id DESC
                    LIMIT 1
                )');
            })
            ->where('users.usr_id', '!=', '1')
            ->where('users.utyp_id', '=', '2')
            ->where('users.usr_active', '=', '1')
            ->select(
                'users.usr_id',
                'users.usr_uuid',
                'users.usr_last_name',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_tin',
                'users.usr_birth_date',
                'users.usr_civil_status',
                'users.pos_id',
                'users.usr_active',
                'positions.pos_id',
                'positions.pos_name',
                'user_addresses.uadd_street',
                'user_addresses.uadd_barangay',
                'user_addresses.uadd_city',
                'user_addresses.uadd_province',
                'user_addresses.uadd_region'
            )
            ->orderBy('positions.pos_id')
            ->orderBy('users.usr_last_name');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%")
                            ->orWhere('users.usr_tin', 'LIKE', "%$term%")
                            ->orWhere('positions.pos_name', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_street', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_barangay', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_city', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_province', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_region', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $boards = $query->paginate(150);

        $positions = DB::table('positions')
            ->select('pos_id', 'pos_name')
            ->orderBy('pos_id')
            ->get();

        $regions = DB::table('location_regions')
            ->where('reg_active', 1)
            ->orderBy('reg_name')
            ->get(['reg_id', 'reg_name']);

        return view('admin.profiling.boards.active', compact('boards', 'search', 'positions', 'regions'));
    }

    public function boards_deleted(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->leftJoin('positions', 'users.pos_id', '=', 'positions.pos_id')
            ->leftJoin('user_addresses', function ($join) {
                $join->on('user_addresses.usr_id', '=', 'users.usr_id')
                    ->whereRaw('user_addresses.uadd_id = (
                    SELECT ua.uadd_id
                    FROM user_addresses ua
                    WHERE ua.usr_id = users.usr_id
                    AND ua.uadd_active = 1
                    ORDER BY ua.uadd_date_created DESC, ua.uadd_id DESC
                    LIMIT 1
                )');
            })
            ->where('users.usr_id', '!=', '1')
            ->where('users.utyp_id', '=', '2')
            ->where('users.usr_active', '=', '0')
            ->select(
                'users.usr_id',
                'users.usr_uuid',
                'users.usr_last_name',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_tin',
                'users.usr_birth_date',
                'users.usr_civil_status',
                'users.pos_id',
                'users.usr_active',
                'positions.pos_id',
                'positions.pos_name',
                'user_addresses.uadd_street',
                'user_addresses.uadd_barangay',
                'user_addresses.uadd_city',
                'user_addresses.uadd_province',
                'user_addresses.uadd_region'
            )
            ->orderBy('positions.pos_id')
            ->orderBy('users.usr_last_name');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%")
                            ->orWhere('users.usr_tin', 'LIKE', "%$term%")
                            ->orWhere('positions.pos_name', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_street', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_barangay', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_city', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_province', 'LIKE', "%$term%")
                            ->orWhere('user_addresses.uadd_region', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $boards = $query->paginate(150);

        return view('admin.profiling.boards.deleted', compact('boards', 'search'));
    }

    public function boards_add(Request $request)
    {
        $request->validate([
            'usr_first_name' => 'required|string|max:255',
            'usr_middle_name' => 'nullable|string|max:255',
            'usr_last_name' => 'required|string|max:255',
            'usr_email' => 'required|email|max:255|unique:users,usr_email',
            'usr_mobile' => 'nullable|string|max:20',
            'usr_tin' => 'nullable|string|max:50',
            'pos_id' => 'required|exists:positions,pos_id',
            'usr_birth_date' => 'required|date|before:today',
            'usr_civil_status' => 'required|in:SINGLE,MARRIED,DIVORCED,SEPARATED,WIDOWED',
            'avatar' => 'nullable|mimes:jpeg,jpg,png,webp|max:8192',

            // address validation
            'street' => 'nullable|string|max:255',
            'region' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'municipality' => 'nullable|string|max:100',
            'barangay' => 'nullable|string|max:100',
        ]);

        $code = '123456';
        $imageName = null;

        // AVATAR UPLOAD
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $fileName = uniqid() . '_' . $file->getClientOriginalName();
            $path = public_path('images/users/' . $fileName);
            $ext = strtolower($file->getClientOriginalExtension());

            if (in_array($ext, ['jpg', 'jpeg'])) {
                $source = imagecreatefromjpeg($file->getPathname());
                imagejpeg($source, $path, 75);
                imagedestroy($source);
            } elseif ($ext === 'png') {
                $source = imagecreatefrompng($file->getPathname());

                if ($source && imageistruecolor($source) === false) {
                    imagepalettetotruecolor($source);
                }

                if ($source) {
                    imagepng($source, $path, 7);
                    imagedestroy($source);
                }
            } elseif ($ext === 'webp') {
                $source = imagecreatefromwebp($file->getPathname());
                imagewebp($source, $path, 75);
                imagedestroy($source);
            }

            $imageName = $fileName;
        }

        DB::beginTransaction();

        // Insert user
        $usr_id = DB::table('users')->insertGetId([
            'usr_uuid' => generateuuid(),
            'utyp_id' => 2,
            'usr_first_name' => strtoupper($request->usr_first_name),
            'usr_middle_name' => $request->usr_middle_name ? strtoupper($request->usr_middle_name) : null,
            'usr_last_name' => strtoupper($request->usr_last_name),
            'usr_email' => $request->usr_email,
            'usr_mobile' => $request->usr_mobile ?: null,
            'usr_tin' => $request->usr_tin ?: null,
            'pos_id' => $request->pos_id,
            'usr_birth_date' => $request->usr_birth_date,
            'usr_civil_status' => $request->usr_civil_status,
            'usr_image_path' => $imageName,
            'usr_password' => md5($code),
            'usr_code' => $code,
            'usr_date_created' => Carbon::now(),
            'usr_created_by' => session('usr_id'),
            'usr_active' => 1
        ]);

        // Insert address (if any field is filled)
        if ($request->street || $request->barangay || $request->municipality || $request->province || $request->region) {
            DB::table('user_addresses')->insert([
                'uadd_uuid' => generateuuid(),
                'usr_id' => $usr_id,
                'add_id' => 1,
                'uadd_street' => normalizeAddressStreet($request->street),
                'uadd_barangay' => strtoupper($request->barangay),
                'uadd_city' => strtoupper($request->municipality),
                'uadd_province' => strtoupper($request->province),
                'uadd_region' => strtoupper($request->region),
                'uadd_date_created' => Carbon::now(),
                'uadd_created_by' => session('usr_id'),
                'uadd_active' => 1,
            ]);
        }

        DB::commit();

        return back()->with('successMessage', 'The user has been added to the list of board members and the password has been set to 123456.');
    }

    public function boards_update_user(Request $request, $usr_id)
    {
        $request->validate([
            'pos_id' => 'required|exists:positions,pos_id',
            'usr_tin' => 'nullable|string|max:50',
            'usr_birth_date' => 'required|date|before:today',
            'usr_civil_status' => 'required|in:SINGLE,MARRIED,DIVORCED,SEPARATED,WIDOWED',
            'avatar' => 'nullable|mimes:jpeg,jpg,png,webp|max:8192',
        ]);

        $board = DB::table('users')
            ->leftJoin('positions', 'users.pos_id', '=', 'positions.pos_id')
            ->where('users.usr_id', '=', $usr_id)
            ->where('users.utyp_id', '=', '2')
            ->select('users.usr_first_name', 'users.usr_last_name', 'positions.pos_name as old_position')
            ->first();

        if (!$board) {
            alert()->error('Error', 'Board member not found.');
            return redirect()->back();
        }

        $newPosition = DB::table('positions')
            ->where('pos_id', '=', $request->pos_id)
            ->value('pos_name');

        $updateData = [
            'pos_id' => $request->pos_id,
            'usr_tin' => $request->usr_tin ?: null,
            'usr_birth_date' => $request->usr_birth_date,
            'usr_civil_status' => $request->usr_civil_status,
            'usr_date_modified' => Carbon::now(),
            'usr_modified_by' => session('usr_id')
        ];

        // AVATAR UPLOAD
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $fileName = uniqid() . '_' . $file->getClientOriginalName();
            $path = public_path('images/users/' . $fileName);
            $ext = strtolower($file->getClientOriginalExtension());

            if (in_array($ext, ['jpg', 'jpeg'])) {
                $source = imagecreatefromjpeg($file->getPathname());
                imagejpeg($source, $path, 75);
                imagedestroy($source);
            } elseif ($ext === 'png') {
                $source = imagecreatefrompng($file->getPathname());

                if ($source && imageistruecolor($source) === false) {
                    imagepalettetotruecolor($source);
                }

                if ($source) {
                    imagepng($source, $path, 7);
                    imagedestroy($source);
                }
            } elseif ($ext === 'webp') {
                $source = imagecreatefromwebp($file->getPathname());
                imagewebp($source, $path, 75);
                imagedestroy($source);
            }

            $updateData['usr_image_path'] = $fileName;
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update($updateData);

        logUserActivity(
            'Manage Board of Members',
            'Updated board member ' . $board->usr_last_name . ', ' . $board->usr_first_name .
            ' - Position FROM [' . ($board->old_position ?? '-') . '] TO [' . $newPosition . ']'
        );

        alert()->success('Success', 'Board member updated successfully.');
        return redirect()->back();
    }

    public function boards_reset_password(Request $request, $usr_id)
    {
        $board = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->where('utyp_id', '=', '2')
            ->first();

        if (!$board) {
            alert()->error('Board member not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_password' => md5('123456'),
                'usr_code' => '123456',
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id')
            ]);

        logUserActivity('Manage Board of Members', 'Reset password for board member ' . $board->usr_last_name . ', ' . $board->usr_first_name);

        session()->flash('successMessage', 'Password has been reset to 123456.');
        return redirect()->back();
    }

    public function boards_delete(Request $request, $usr_id)
    {
        $board = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->where('utyp_id', '=', '2')
            ->first();

        if (!$board) {
            alert()->error('Board member not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
                'usr_active' => 0
            ]);

        logUserActivity('Manage Board of Members', 'Deleted member ' . $board->usr_last_name . ', ' . $board->usr_first_name);

        session()->flash('successMessage', 'Member has been deleted.');
        return redirect()->back();
    }

    public function boards_restore(Request $request, $usr_id)
    {
        $board = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->where('utyp_id', '=', '2')
            ->first();

        if (!$board) {
            alert()->error('Board member not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
                'usr_active' => 1
            ]);

        logUserActivity('Manage Board of Members', 'Restored member ' . $board->usr_last_name . ', ' . $board->usr_first_name);

        session()->flash('successMessage', 'Member has been restored.');
        return redirect()->back();
    }
    // END BOARD OF MEMBERS

    // START APPLICATIONS
    public function applicants_for_approval(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->where('users.utyp_id', '=', 3)
            ->where('users.usr_active', '=', 1)
            ->where('users.usr_activation_status', '=', 0)
            ->select(
                'users.usr_id',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_last_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_date_created'
            )
            ->orderBy('users.usr_date_created', 'desc');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $applicants = $query->paginate(150);

        return view('admin.profiling.applicants.for_approval', compact('applicants', 'search'));
    }


    public function applicants_approve(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('users.usr_id', '=', $usr_id)
            ->where('users.utyp_id', '=', 3)
            ->where('users.usr_active', '=', 1)
            ->where('users.usr_activation_status', '=', 0)
            ->first();

        if (!$user) {
            alert()->error('Error', 'Applicant not found or already processed.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_activation_status' => 1,
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
            ]);

        logUserActivity('Manage Applicants', 'Approved applicant ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', 'Applicant has been approved.');
        return redirect()->back();
    }

    public function applicants_approved(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->where('users.utyp_id', '=', 3)
            ->where('users.usr_active', '=', 1)
            ->where('users.usr_activation_status', '=', 1)
            ->select(
                'users.usr_id',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_last_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_date_created'
            )
            ->orderBy('users.usr_date_created', 'desc');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $applicants = $query->paginate(150);

        return view('admin.profiling.applicants.approved', compact('applicants', 'search'));
    }

    public function applicants_reset_password(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->where('utyp_id', '=', 3)
            ->where('usr_active', '=', 1)
            ->where('usr_activation_status', '=', 1)
            ->first();

        if (!$user) {
            alert()->error('Error', 'Applicant not found.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_password' => md5('123456'),
                'usr_code' => '123456',
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
            ]);

        logUserActivity('Manage Applicants', 'Reset password for applicant ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', 'Password has been reset to 123456.');
        return redirect()->back();
    }

    public function applicants_deleted(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('users')
            ->where('users.utyp_id', '=', 3)
            ->where('users.usr_active', '=', 0)
            ->select(
                'users.usr_id',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_last_name',
                'users.usr_email',
                'users.usr_mobile',
                'users.usr_date_created',
                'users.usr_activation_status'
            )
            ->orderBy('users.usr_date_modified', 'desc');

        // Search filter
        if (!empty($search)) {
            $terms = preg_split('/[\s,]+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

            $query->where(function ($outer) use ($terms) {
                foreach ($terms as $term) {
                    $outer->where(function ($q) use ($term) {
                        $q->where('users.usr_last_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_first_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_middle_name', 'LIKE', "%$term%")
                            ->orWhere('users.usr_email', 'LIKE', "%$term%")
                            ->orWhere('users.usr_mobile', 'LIKE', "%$term%");
                    });
                }
            });
        }

        $applicants = $query->paginate(150);

        return view('admin.profiling.applicants.deleted', compact('applicants', 'search'));
    }

    public function applicants_deleted_restore(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->where('utyp_id', '=', 3)
            ->where('usr_active', '=', 0)
            ->first();

        if (!$user) {
            alert()->error('Error', 'Applicant not found.');
            return redirect()->back();
        }

        // Activation status is kept: rejected (0) goes back to For Approval, deactivated (1) goes back to Approved.
        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_active' => 1,
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
            ]);

        logUserActivity('Manage Applicants', 'Restored applicant ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', $user->usr_activation_status == 1
            ? 'Member has been restored to the Approved list.'
            : 'Applicant has been restored to the For Approval list.');
        return redirect()->back();
    }

    public function applicants_view($usr_id)
    {
        $user = DB::table('users')
            ->where('users.usr_id', '=', $usr_id)
            ->where('users.utyp_id', '=', 3)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Applicant not found.'], 404);
        }

        $address = DB::table('user_addresses')
            ->leftJoin('addresses', 'addresses.add_id', '=', 'user_addresses.add_id')
            ->where('user_addresses.usr_id', '=', $usr_id)
            ->where('user_addresses.uadd_active', '=', 1)
            ->orderBy('user_addresses.uadd_id', 'desc')
            ->select(
                'addresses.add_name',
                'user_addresses.uadd_street',
                'user_addresses.uadd_barangay',
                'user_addresses.uadd_city',
                'user_addresses.uadd_province',
                'user_addresses.uadd_region'
            )
            ->first();

        $birth = !empty($user->usr_birth_date) ? Carbon::parse($user->usr_birth_date) : null;

        $addressLine = $address
            ? collect([
                $address->uadd_street,
                $address->uadd_barangay,
                $address->uadd_city,
                $address->uadd_province,
                $address->uadd_region,
            ])->filter()->implode(', ')
            : '';

        // DB stores the filename only; the folder is implied by the column.
        $img = fn($file, $folder) => $file ? asset("images/{$folder}/{$file}") : null;

        return response()->json([
            'usr_first_name' => $user->usr_first_name,
            'usr_middle_name' => $user->usr_middle_name,
            'usr_last_name' => $user->usr_last_name,
            'usr_email' => $user->usr_email,
            'usr_mobile' => $user->usr_mobile,
            'usr_birth_date' => $birth ? $birth->format('m/d/Y') : null,
            'age' => $birth ? $birth->age . ' yrs old' : null,
            'usr_gender' => $user->usr_gender,
            'usr_civil_status' => $user->usr_civil_status,
            'usr_industry_sector' => $user->usr_industry_sector,
            'usr_employment_status' => $user->usr_employment_status,
            'usr_job_title' => $user->usr_job_title,
            'address_label' => $address->add_name ?? null,
            'address' => $addressLine,
            'usr_date_created' => $user->usr_date_created
                ? Carbon::parse($user->usr_date_created)->format('m/d/Y h:i A')
                : null,
            'usr_image_path' => $img($user->usr_image_path, 'users'),
            'usr_front_valid_id' => $img($user->usr_front_valid_id, 'ids'),
            'usr_back_valid_id' => $img($user->usr_back_valid_id, 'ids'),
        ]);
    }

    public function applicants_delete(Request $request, $usr_id)
    {
        $user = DB::table('users')
            ->where('users.usr_id', '=', $usr_id)
            ->where('users.utyp_id', '=', 3)
            ->first();

        if (!$user) {
            alert()->error('Error', 'Applicant not found or already processed.');
            return redirect()->back();
        }

        // usr_active = 0 + usr_activation_status = 0  =>  "application rejected" on login
        DB::table('users')
            ->where('usr_id', '=', $usr_id)
            ->update([
                'usr_active' => 0,
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => session('usr_id'),
            ]);

        logUserActivity('Manage Applicants', 'Deleted applicant ' . $user->usr_last_name . ', ' . $user->usr_first_name);

        session()->flash('successMessage', 'Applicant has been deleted.');
        return redirect()->back();
    }
    // END APPLICATIONS
}