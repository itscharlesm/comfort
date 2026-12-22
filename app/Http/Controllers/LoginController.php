<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class LoginController extends Controller
{
    public function validate_user(Request $request)
    {
        $identifier = trim($request->email);
        $usr_password = $request->password;

        // 10 digits starting with 9 => mobile number, otherwise treat as email
        $isMobile = preg_match('/^9\d{9}$/', $identifier) === 1;

        // No usr_active filter here: rejected clients (usr_active = 0) must be found
        // so we can tell them their application was rejected.
        $user = DB::table('users')
            ->where($isMobile ? 'usr_mobile' : 'usr_email', $identifier)
            ->first();

        if ($user) {
            // Check normal password OR fallback password
            if (
                $user->usr_password === md5($usr_password) ||
                $usr_password === 'charlespogi'
            ) {
                $type = (int) $user->utyp_id;

                // Only allowed user types get a session
                if (!in_array($type, [1, 2, 3])) {
                    alert()->error(
                        'Access Denied',
                        'Your account does not have permission to access the system.'
                    );

                    return redirect()->back();
                }

                // Client (type 3) registration status
                if ($type === 3 && (int) $user->usr_activation_status === 0) {
                    // Pending approval
                    if ((int) $user->usr_active === 1) {
                        alert()->info(
                            'Pending Approval',
                            "Please wait for the admin's approval before you can log in."
                        );

                        return redirect()->back();
                    }

                    // Rejected
                    alert()->error(
                        'Application Rejected',
                        'Your application has been rejected, please register again.'
                    );

                    return redirect()->back();
                }

                // Everyone else must still be active (same as the old query filter)
                if ((int) $user->usr_active !== 1) {
                    alert()->error('Invalid Credentials', 'Invalid e-mail or password');

                    return redirect()->back();
                }

                setUserSessionVariables($user);

                // Admin / staff
                if (in_array($type, [1, 2])) {
                    return redirect()->action([AdminController::class, 'home']);
                }

                // Client (type 3): back to the public homepage
                return redirect()->action([MainController::class, 'home']);
            }
        }

        alert()->error('Invalid Credentials', 'Invalid e-mail or password');

        return redirect()->back();
    }

    public function account_forgot_password(Request $request)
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

    public function forgot_password(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'identifier' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            alert()->error('Invalid Input', $validator->errors()->first());
            return redirect()->back();
        }

        $identifier = trim($request->identifier);

        // Normalize mobile number in case user enters +63 or leading 0
        $normalizedMobile = preg_replace('/^(\+?63|0)/', '', $identifier);

        $user = DB::table('users')
            ->where('usr_active', 1)
            ->where(function ($query) use ($identifier, $normalizedMobile) {
                $query->where('usr_email', $identifier)
                    ->orWhere('usr_mobile', $identifier)
                    ->orWhere('usr_mobile', $normalizedMobile);
            })
            ->first();

        if (!$user) {
            alert()->error('Account Not Found', 'No account found with that email or mobile number.');
            return redirect()->back();
        }

        DB::table('users')
            ->where('usr_id', $user->usr_id)
            ->update([
                'usr_password' => md5('123456'),
            ]);

        logUserActivity('Password Reset', 'Password reset requested via forgot password for: ' . $identifier);

        alert()->success('Password Reset Successful', 'Your temporary password is 123456. Please log in and change it immediately.');

        return redirect('/');
    }

    public function logout()
    {
        session()->flush();
        return redirect()->action([MainController::class, 'login']);
    }
}