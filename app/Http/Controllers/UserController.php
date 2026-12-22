<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class UserController extends Controller
{
    // ACCOUNT START
    public function account(Request $request)
    {
        $user = DB::table('users')
            ->where('usr_id', session('usr_id'))
            ->first();

        $regions = DB::table('location_regions')
            ->where('reg_active', 1)
            ->orderBy('reg_name')
            ->get(['reg_id', 'reg_name']);

        $addresses = DB::table('user_addresses as ua')
            ->leftJoin('addresses as a', 'ua.add_id', '=', 'a.add_id')
            ->where('ua.usr_id', session('usr_id'))
            ->select('ua.*', 'a.add_name')
            ->get();

        $address_labels = DB::table('addresses')
            ->orderBy('add_name')
            ->get(['add_id', 'add_name']);

        return view('admin.account', compact('user', 'regions', 'addresses', 'address_labels'));
    }

    public function account_update(Request $request)
    {
        $request->validate([
            'usr_gender' => 'nullable|in:MALE,FEMALE',
        ]);

        $updateData = [
            'usr_first_name' => strtoupper($request->usr_first_name),
            'usr_middle_name' => strtoupper($request->usr_middle_name),
            'usr_last_name' => strtoupper($request->usr_last_name),
            'usr_birth_date' => $request->usr_birth_date,
        ];

        // GENDER (a disabled select isn't submitted, so only update when it's sent)
        if ($request->filled('usr_gender')) {
            $updateData['usr_gender'] = $request->usr_gender;
        }

        // AVATAR UPLOAD
        if ($request->hasFile('avatar')) {

            $request->validate([
                'avatar' => 'mimes:jpeg,jpg,png,webp|max:8192'
            ]);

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
            ->where('usr_id', session('usr_id'))
            ->update($updateData);

        return back()->with('successMessage', 'Account updated successfully.');
    }

    public function account_address_add(Request $request)
    {
        $request->validate([
            'add_id' => 'nullable|integer|exists:addresses,add_id',
            'street' => 'nullable|string|max:255',
            'region' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'municipality' => 'nullable|string|max:100',
            'barangay' => 'nullable|string|max:100',
        ]);

        DB::table('user_addresses')->insert([
            'uadd_uuid' => generateuuid(),
            'usr_id' => session('usr_id'),
            'add_id' => $request->add_id ?: null,
            'uadd_street' => normalizeAddressStreet($request->street),
            'uadd_barangay' => strtoupper($request->barangay),
            'uadd_city' => strtoupper($request->municipality),
            'uadd_province' => strtoupper($request->province),
            'uadd_region' => strtoupper($request->region),
            'uadd_active' => 1,
        ]);

        return back()->with('successMessage', 'Address added successfully.');
    }

    public function account_address_edit(Request $request)
    {
        $request->validate([
            'uadd_id' => 'required|integer',
            'street' => 'nullable|string|max:255',
        ]);

        $updateData = [
            'uadd_street' => normalizeAddressStreet($request->street),
            'uadd_active' => $request->has('uadd_active') ? 1 : 0,
        ];

        if ($request->region)
            $updateData['uadd_region'] = strtoupper($request->region);
        if ($request->province)
            $updateData['uadd_province'] = strtoupper($request->province);
        if ($request->municipality)
            $updateData['uadd_city'] = strtoupper($request->municipality);
        if ($request->barangay)
            $updateData['uadd_barangay'] = strtoupper($request->barangay);

        DB::table('user_addresses')
            ->where('uadd_id', $request->uadd_id)
            ->where('usr_id', session('usr_id'))
            ->update($updateData);

        return back()->with('successMessage', 'Address updated successfully.');
    }

    public function account_update_password(Request $request)
    {
        $current_password = $request->current_password;
        $new_password1 = $request->new_password1;
        $new_password2 = $request->new_password2;

        $user = DB::table('users')
            ->where('usr_id', '=', session('usr_id'))
            ->first();

        if (md5($current_password) == $user->usr_password) {
            if ($new_password1 == $new_password2) {

                DB::table('users')
                    ->where('usr_id', '=', session('usr_id'))
                    ->update([
                        'usr_password' => md5($new_password1)
                    ]);

                alert()->success('Success', 'User password has been changed.');
            } else {
                alert()->warning('Warning', 'Password did not matched.');
            }
        } else {
            alert()->warning('Warning', 'Incorrect user password.');
        }
        return redirect()->action([AdminController::class, 'home']);
    }

    public function homepage_account_personal_id()
    {
        $user = DB::table('users')
            ->where('usr_id', session('usr_id'))
            ->where('usr_active', 1)
            ->where('utyp_id', 3)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $birth = !empty($user->usr_birth_date) ? Carbon::parse($user->usr_birth_date) : null;

        return response()->json([
            'full_name' => trim(
                $user->usr_first_name . ' ' .
                (!empty($user->usr_middle_name) ? $user->usr_middle_name . ' ' : '') .
                $user->usr_last_name
            ),
            'member_no' => 'KAH-' . str_pad($user->usr_id, 5, '0', STR_PAD_LEFT),
            'age' => $birth ? $birth->age : null,
            'member_since' => $user->usr_date_created
                ? Carbon::parse($user->usr_date_created)->format('M d, Y')
                : null,
            'sector' => $user->usr_industry_sector,
            'gender' => $user->usr_gender,
            'job_title' => $user->usr_job_title,
            'photo' => asset(getAvatar($user->usr_id)),
        ]);
    }

    public function homepage_account_personal_details()
    {
        $user = DB::table('users')
            ->where('usr_id', session('usr_id'))
            ->where('usr_active', 1)
            ->where('utyp_id', 3)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $address = DB::table('user_addresses')
            ->leftJoin('addresses', 'addresses.add_id', '=', 'user_addresses.add_id')
            ->where('user_addresses.usr_id', $user->usr_id)
            ->where('user_addresses.uadd_active', 1)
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

        return response()->json([
            'full_name' => trim($user->usr_first_name . ' ' . ($user->usr_middle_name ? $user->usr_middle_name . ' ' : '') . $user->usr_last_name),
            'usr_email' => $user->usr_email,
            'usr_mobile' => $user->usr_mobile ? '+63 ' . $user->usr_mobile : null,
            'usr_birth_date' => $birth ? $birth->format('F d, Y') : null,
            'age' => $birth ? $birth->age . ' yrs old' : null,
            'usr_gender' => $user->usr_gender,
            'usr_civil_status' => $user->usr_civil_status,
            'usr_industry_sector' => $user->usr_industry_sector,
            'usr_employment_status' => $user->usr_employment_status,
            'usr_job_title' => $user->usr_job_title,
            'address_label' => $address->add_name ?? null,
            'address' => $addressLine,
            'usr_date_created' => $user->usr_date_created
                ? Carbon::parse($user->usr_date_created)->format('F d, Y')
                : null,
        ]);
    }

    public function homepage_account_update_password(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password1' => 'required|string|min:6|max:255',
            'new_password2' => 'required|string',
        ]);

        if ($validator->fails()) {
            alert()->error('Invalid Input', $validator->errors()->first());
            return redirect()->back();
        }

        $user = DB::table('users')
            ->where('usr_id', session('usr_id'))
            ->where('usr_active', 1)
            ->first();

        if (!$user) {
            alert()->error('Not Logged In', 'Please log in again.');
            return redirect('/');
        }

        // Passwords in this system are stored as md5 (same as login / forgot_password)
        if (md5($request->current_password) !== $user->usr_password) {
            alert()->error('Incorrect Password', 'Your current password is incorrect.');
            return redirect()->back();
        }

        if ($request->new_password1 !== $request->new_password2) {
            alert()->error('Passwords Do Not Match', 'The new passwords you typed are not the same.');
            return redirect()->back();
        }

        if ($request->new_password1 === $request->current_password) {
            alert()->error('Same Password', 'Your new password must be different from the current one.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', $user->usr_id)
            ->update(['usr_password' => md5($request->new_password1)]);

        logUserActivity('Password Changed', 'User changed their password from the homepage.');

        alert()->success('Password Updated', 'Your password has been changed.');

        return redirect()->back();
    }

    public function homepage_account_forgot_password(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'verify_by' => 'required|in:mobile,email',
            'mobile' => 'required_if:verify_by,mobile|nullable|regex:/^9\d{9}$/',
            'email' => 'required_if:verify_by,email|nullable|email|max:255',
        ], [
            'mobile.regex' => 'Mobile number must be 10 digits and start with 9 (e.g. 9171234567).',
        ]);

        if ($validator->fails()) {
            alert()->error('Invalid Input', $validator->errors()->first());
            return redirect()->back();
        }

        $query = DB::table('users')
            ->where('usr_active', 1)
            ->whereRaw('LOWER(TRIM(usr_first_name)) = ?', [mb_strtolower(trim($request->first_name))])
            ->whereRaw('LOWER(TRIM(usr_last_name)) = ?', [mb_strtolower(trim($request->last_name))]);

        if ($request->verify_by === 'mobile') {
            $query->where('usr_mobile', trim($request->mobile));
        } else {
            $query->whereRaw('LOWER(TRIM(usr_email)) = ?', [mb_strtolower(trim($request->email))]);
        }

        $user = $query->first();

        if (!$user) {
            alert()->error('Account Not Found', 'We could not find an account matching those details. Please check and try again.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', $user->usr_id)
            ->update([
                'usr_password' => md5('123456'),
                'usr_code' => '123456', // same as users_reset_password(); remove if not needed
                'usr_date_modified' => Carbon::now(),
                'usr_modified_by' => $user->usr_id,
            ]);

        // Stays on screen until they click OK (no auto-close timer)
        alert()
            ->success('Password Reset', 'Your password has been reset to 123456. Please log in and change it right away.')
            ->persistent(true);

        return redirect('/');
    }
    // ACCOUNT END
}