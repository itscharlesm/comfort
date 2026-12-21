<?php

namespace App\Http\Controllers;

use DB;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function home()
    {
        $sessionBranchId = session('branch_id');

        $logins = DB::table('user_login_logs')
            ->select('users.usr_last_name', 'users.usr_first_name', 'users.usr_image_path', 'user_login_logs.*', DB::raw('max(user_login_logs.log_date) as log_date_max'))
            ->join('users', 'users.usr_id', 'user_login_logs.usr_id')
            ->orderBy('log_date_max', 'desc')
            ->groupby('user_login_logs.usr_id')
            ->limit(3)
            ->get();

        $query = DB::table('announcements')
            ->join('users', 'users.usr_id', 'announcements.ann_created_by')
            ->leftJoin('branches', 'announcements.branch_id', '=', 'branches.branch_id')
            ->select('announcements.*', 'branches.branch_name')
            ->where('ann_active', '=', '1');

        // Branch filter (unless branch_id = 1 / ALL)
        if ($sessionBranchId != 1) {
            $query->where('announcements.branch_id', $sessionBranchId);
        }

        $announcements = $query
            ->orderBy('ann_date_created', 'DESC')
            ->limit(6)
            ->get();

        // Branch dropdown: branch_id = 1 ("ALL") can see every branch;
        // everyone else only sees their own branch
        if ($sessionBranchId == 1) {
            $branches = DB::table('branches')
                ->select('branch_id', 'branch_name')
                ->where('branch_active', 1)
                ->get();
        } else {
            $branches = DB::table('branches')
                ->select('branch_id', 'branch_name')
                ->where('branch_active', 1)
                ->where('branch_id', $sessionBranchId)
                ->get();
        }

        return view('admin.home.main', compact('logins', 'announcements', 'branches'));
    }
}