<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;

class ManagementController extends Controller
{
    // START ADDRESSES
    public function addresses_active(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('addresses')
            ->leftJoin('users as creator', 'addresses.add_created_by', '=', 'creator.usr_id')
            ->leftJoin('users as modifier', 'addresses.add_modified_by', '=', 'modifier.usr_id')
            ->where('addresses.add_active', '=', '1');

        $query->select(
            'addresses.add_id',
            'addresses.add_name',
            'addresses.add_date_created',
            'addresses.add_date_modified',
            'addresses.add_active',

            // Created by
            'creator.usr_first_name as created_first_name',
            'creator.usr_last_name as created_last_name',

            // Modified by
            'modifier.usr_first_name as modified_first_name',
            'modifier.usr_last_name as modified_last_name'
        );

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('addresses.add_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_last_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_last_name', 'LIKE', "%$search%");
            });
        }

        $query->orderBy('addresses.add_name', 'asc');

        $addresses = $query->paginate(500);

        return view('admin.management.addresses.active', compact('addresses', 'search'));
    }

    public function addresses_deleted(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('addresses')
            ->leftJoin('users as creator', 'addresses.add_created_by', '=', 'creator.usr_id')
            ->leftJoin('users as modifier', 'addresses.add_modified_by', '=', 'modifier.usr_id')
            ->where('addresses.add_active', '=', '0');

        $query->select(
            'addresses.add_id',
            'addresses.add_name',
            'addresses.add_date_created',
            'addresses.add_date_modified',
            'addresses.add_active',

            // Created by
            'creator.usr_first_name as created_first_name',
            'creator.usr_last_name as created_last_name',

            // Modified by
            'modifier.usr_first_name as modified_first_name',
            'modifier.usr_last_name as modified_last_name'
        );

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('addresses.add_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_last_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_last_name', 'LIKE', "%$search%");
            });
        }

        $query->orderBy('addresses.add_name', 'asc');

        $addresses = $query->paginate(500);

        return view('admin.management.addresses.deleted', compact('addresses', 'search'));
    }

    public function addresses_add(Request $request)
    {
        $request->validate([
            'add_name' => 'required|string|max:255|unique:addresses,add_name',
        ]);

        DB::table('addresses')->insert([
            'add_uuid' => generateuuid(),
            'add_name' => strtoupper($request->add_name),
            'add_date_created' => Carbon::now(),
            'add_created_by' => session('usr_id'),
            'add_active' => 1,
        ]);

        logUserActivity('Manage Addresses', 'Added new address ' . $request->add_name);

        session()->flash('successMessage', 'Address has been added.');
        return redirect()->back();
    }

    public function addresses_update(Request $request, $add_id)
    {
        // Validate request
        $request->validate([
            'add_name' => 'required|string|max:255',
        ]);

        DB::table('addresses')
            ->where('add_id', $add_id)
            ->update([
                'add_name' => strtoupper($request->add_name),
                'add_date_modified' => Carbon::now(),
                'add_modified_by' => session('usr_id'),
            ]);

        logUserActivity('Manage Addresses', 'Updated address ' . $request->add_name);

        session()->flash('successMessage', 'Address has been updated.');
        return redirect()->back();
    }

    public function addresses_delete(Request $request, $add_id)
    {
        $address = DB::table('addresses')
            ->where('add_id', '=', $add_id)
            ->first();

        if (!$address) {
            alert()->error('Client not found.');
            return redirect()->back();
        }

        DB::table('addresses')
            ->where('add_id', '=', $add_id)
            ->update([
                'add_date_modified' => Carbon::now(),
                'add_modified_by' => session('usr_id'),
                'add_active' => 0,
            ]);

        logUserActivity('Manage Addresses', 'Deleted address ' . $address->add_name);

        session()->flash('successMessage', 'Address has been Deleted.');
        return redirect()->back();
    }

    public function addresses_restore(Request $request, $add_id)
    {
        $address = DB::table('addresses')
            ->where('add_id', '=', $add_id)
            ->first();

        if (!$address) {
            alert()->error('Client not found.');
            return redirect()->back();
        }

        DB::table('addresses')
            ->where('add_id', '=', $add_id)
            ->update([
                'add_date_modified' => Carbon::now(),
                'add_modified_by' => session('usr_id'),
                'add_active' => 1,
            ]);

        logUserActivity('Manage Addresses', 'Restored address ' . $address->add_name);

        session()->flash('successMessage', 'Address has been Restored.');
        return redirect()->back();
    }
    // END ADDRESSES

    // START BRANCHES
    public function branches_active(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('branches')
            ->leftJoin('users as creator', 'branches.branch_created_by', '=', 'creator.usr_id')
            ->leftJoin('users as modifier', 'branches.branch_modified_by', '=', 'modifier.usr_id')
            ->where('branches.branch_id', '!=', 1)
            ->where('branches.branch_active', '=', '1');

        $query->select(
            'branches.branch_id',
            'branches.branch_name',
            'branches.branch_latitude',
            'branches.branch_longitude',
            'branches.branch_date_created',
            'branches.branch_date_modified',
            'branches.branch_active',

            // Created by
            'creator.usr_first_name as created_first_name',
            'creator.usr_last_name as created_last_name',

            // Modified by
            'modifier.usr_first_name as modified_first_name',
            'modifier.usr_last_name as modified_last_name'
        );

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('branches.branch_name', 'LIKE', "%$search%")
                    ->orWhere('branches.branch_latitude', 'LIKE', "%$search%")
                    ->orWhere('branches.branch_longitude', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_last_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_last_name', 'LIKE', "%$search%");
            });
        }

        $query->orderBy('branches.branch_name', 'asc');

        $branches = $query->paginate(500);

        return view('admin.management.branches.active', compact('branches', 'search'));
    }

    public function branches_deleted(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('branches')
            ->leftJoin('users as creator', 'branches.branch_created_by', '=', 'creator.usr_id')
            ->leftJoin('users as modifier', 'branches.branch_modified_by', '=', 'modifier.usr_id')
            ->where('branches.branch_id', '!=', 1)
            ->where('branches.branch_active', '=', '0');

        $query->select(
            'branches.branch_id',
            'branches.branch_name',
            'branches.branch_date_created',
            'branches.branch_date_modified',
            'branches.branch_active',

            // Created by
            'creator.usr_first_name as created_first_name',
            'creator.usr_last_name as created_last_name',

            // Modified by
            'modifier.usr_first_name as modified_first_name',
            'modifier.usr_last_name as modified_last_name'
        );

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('branches.branch_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('creator.usr_last_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('modifier.usr_last_name', 'LIKE', "%$search%");
            });
        }

        $query->orderBy('branches.branch_name', 'asc');

        $branches = $query->paginate(500);

        return view('admin.management.branches.deleted', compact('branches', 'search'));
    }

    public function branches_add(Request $request)
    {
        $request->validate([
            'branch_name' => 'required|string|max:255',
            'branch_longitude' => 'required|string|max:255',
            'branch_latitude' => 'required|string|max:255',
        ]);

        // Check if branch already exists (active or inactive)
        $existingBranch = DB::table('branches')
            ->where('branch_name', $request->branch_name)
            ->first();

        // If existing branch found
        if ($existingBranch) {

            // If inactive, reactivate it
            if ($existingBranch->branch_active == 0) {

                DB::table('branches')
                    ->where('branch_id', $existingBranch->branch_id)
                    ->update([
                        'branch_active' => 1,
                    ]);

                // Restore related service package location
                DB::table('service_package_locations')
                    ->where('branch_id', $existingBranch->branch_id)
                    ->update(['svcpl_active' => 1]);

                logUserActivity('Manage Branches', 'Reactivated branch ' . $request->branch_name);

                session()->flash('successMessage', 'Existing branch has been reactivated.');
                return redirect()->back();
            }

            // If already active
            session()->flash('errorMessage', 'Branch already exists.');
            return redirect()->back();
        }

        // Create new branch
        $branch_id = DB::table('branches')->insertGetId([
            'branch_uuid' => generateuuid(),
            'branch_name' => strtoupper($request->branch_name),
            'branch_longitude' => $request->branch_longitude,
            'branch_latitude' => $request->branch_latitude,
            'branch_date_created' => Carbon::now(),
            'branch_created_by' => session('usr_id'),
            'branch_active' => 1,
        ]);

        DB::table('service_package_locations')->insert([
            'svcpl_uuid' => generateuuid(),
            'branch_id' => $branch_id,
            'svcpl_first_cost' => 100.00,
            'svcpl_succeeding_cost' => 10.00,
            'svcpl_date_created' => Carbon::now(),
            'svcpl_created_by' => session('usr_id'),
            'svcpl_active' => 1,
        ]);

        logUserActivity('Manage Branches', 'Added new branch ' . $request->branch_name);
        session()->flash('successMessage', 'Branch has been added.');
        return redirect()->back();
    }

    public function branches_update(Request $request, $branch_id)
    {
        // Validate request
        $request->validate([
            'branch_name' => 'required|string|max:255',
            'branch_latitude' => 'required|numeric',
            'branch_longitude' => 'required|numeric',
        ]);

        DB::table('branches')
            ->where('branch_id', $branch_id)
            ->update([
                'branch_name' => strtoupper($request->branch_name),
                'branch_latitude' => $request->branch_latitude,
                'branch_longitude' => $request->branch_longitude,
                'branch_date_modified' => Carbon::now(),
                'branch_modified_by' => session('usr_id'),
            ]);

        logUserActivity('Manage Branches', 'Updated branch ' . $request->branch_name);

        session()->flash('successMessage', 'Branch has been updated.');
        return redirect()->back();
    }

    public function branches_delete(Request $request, $branch_id)
    {
        $branch = DB::table('branches')
            ->where('branch_id', '=', $branch_id)
            ->first();

        if (!$branch) {
            alert()->error('Branch not found.');
            return redirect()->back();
        }

        // Deactivate branch
        DB::table('branches')
            ->where('branch_id', '=', $branch_id)
            ->update([
                'branch_date_modified' => Carbon::now(),
                'branch_modified_by' => session('usr_id'),
                'branch_active' => 0,
            ]);

        // Deactivate related service package location
        DB::table('service_package_locations')
            ->where('branch_id', '=', $branch_id)
            ->update([
                'svcpl_active' => 0,
            ]);

        logUserActivity('Manage Branches', 'Deleted branch ' . $branch->branch_name);

        session()->flash('successMessage', 'Branch has been Deleted.');
        return redirect()->back();
    }

    public function branches_restore(Request $request, $branch_id)
    {
        $branch = DB::table('branches')
            ->where('branch_id', '=', $branch_id)
            ->first();

        if (!$branch) {
            alert()->error('Branch not found.');
            return redirect()->back();
        }

        // Restore branch
        DB::table('branches')
            ->where('branch_id', '=', $branch_id)
            ->update([
                'branch_date_modified' => Carbon::now(),
                'branch_modified_by' => session('usr_id'),
                'branch_active' => 1,
            ]);

        // Restore related service package location
        DB::table('service_package_locations')
            ->where('branch_id', '=', $branch_id)
            ->update([
                'svcpl_active' => 1,
            ]);

        logUserActivity('Manage Branches', 'Restored branch ' . $branch->branch_name);

        session()->flash('successMessage', 'Branch has been Restored.');
        return redirect()->back();
    }
    // END BRANCHES

    // START LOGS
    public function login_histories(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('user_login_logs')
            ->leftJoin('users', 'user_login_logs.usr_id', '=', 'users.usr_id');

        $query->select(
            'user_login_logs.log_id',
            'user_login_logs.log_date',
            'user_login_logs.log_ip',
            'user_login_logs.log_mac',
            'users.usr_first_name',
            'users.usr_last_name'
        );

        // SEARCH
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('users.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('users.usr_last_name', 'LIKE', "%$search%")
                    ->orWhere('user_login_logs.log_ip', 'LIKE', "%$search%")
                    ->orWhere('user_login_logs.log_mac', 'LIKE', "%$search%");
            });
        }

        // IMPORTANT: latest first
        $query->orderBy('user_login_logs.log_date', 'desc');

        $logs = $query->paginate(1000);

        return view('admin.management.logs.login', compact('logs', 'search'));
    }

    public function user_histories(Request $request)
    {
        $search = $request->search ?? '';

        $query = DB::table('user_activity_logs')
            ->leftJoin('users', 'user_activity_logs.usr_id', '=', 'users.usr_id')
            ->where('user_activity_logs.log_active', '=', '1');

        $query->select(
            'user_activity_logs.log_id',
            'user_activity_logs.log_date',
            'user_activity_logs.log_title',
            'user_activity_logs.log_details',
            'user_activity_logs.log_active',
            'users.usr_first_name',
            'users.usr_last_name'
        );

        // SEARCH
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('users.usr_first_name', 'LIKE', "%$search%")
                    ->orWhere('users.usr_last_name', 'LIKE', "%$search%")
                    ->orWhere('user_activity_logs.log_title', 'LIKE', "%$search%")
                    ->orWhere('user_activity_logs.log_details', 'LIKE', "%$search%");
            });
        }

        // IMPORTANT: latest first
        $query->orderBy('user_activity_logs.log_date', 'desc');

        $logs = $query->paginate(1000);

        return view('admin.management.logs.user', compact('logs', 'search'));
    }
    // END LOGS
}
