<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class MainController extends Controller
{
    public function home()
    {
        $latestAnnouncements = collect();

        if (session('usr_id')) {
            $latestAnnouncements = DB::table('announcements')
                ->join('users', 'users.usr_id', 'announcements.ann_created_by')
                ->where('ann_active', '=', '1')
                ->orderBy('ann_date_created', 'DESC')
                ->limit(2)
                ->get();
        }

        $vision = DB::table('homepage_vision')->where('vis_active', 1)->first();
        $mission = DB::table('homepage_mission')->where('mis_active', 1)->first();

        $goals = DB::table('homepage_goals')->where('goals_active', 1)->first();
        $objectives = DB::table('homepage_objectives')->where('obj_active', 1)->first();

        // Board members grouped by position (pos_id 1..6) -> one org-chart level each.
        $members = DB::table('users')
            ->join('positions', 'users.pos_id', '=', 'positions.pos_id')
            ->where('users.usr_active', 1)
            ->where('positions.pos_active', 1)
            ->whereIn('positions.pos_id', [1, 2, 3, 4, 5, 6])
            ->select(
                'users.usr_id',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_last_name',
                'positions.pos_id',
                'positions.pos_name'
            )
            ->orderBy('positions.pos_id', 'asc')
            ->orderBy('users.usr_last_name', 'asc')
            ->orderBy('users.usr_first_name', 'asc')
            ->get();

        // Latest 2 approved questions (newest answered first)
        $latestQuestions = DB::table('homepage_questions')
            ->leftJoin('users', 'homepage_questions.usr_id', '=', 'users.usr_id')
            ->where('homepage_questions.que_status', '=', 'APPROVED')
            ->where('homepage_questions.que_active', '=', 1)
            ->select(
                'homepage_questions.que_id',
                'homepage_questions.que_question',
                'homepage_questions.que_answer',
                'homepage_questions.que_video_link',
                'homepage_questions.que_date_answered',
                'users.usr_first_name',
                'users.usr_last_name',
                DB::raw('CASE
                    WHEN homepage_questions.que_is_anonymous = 1
                        OR homepage_questions.usr_id IS NULL
                        OR homepage_questions.usr_id = 0
                    THEN 1 ELSE 0 END AS is_anonymous')
            )
            ->orderBy('homepage_questions.que_date_answered', 'desc')
            ->limit(2)
            ->get();

        $levels = $members->groupBy('pos_id');

        $partners = DB::table('homepage_partners')
            ->where('prt_active', 1)
            ->orderBy('prt_title', 'asc')
            ->get();

        // Carousel (only active slides; empty collection => carousel is hidden)
        $carousel = DB::table('homepage_carousel')
            ->where('crsl_active', 1)
            ->orderBy('crsl_id', 'asc')
            ->get();

        return view('homepage.home', compact(
            'latestAnnouncements',
            'vision',
            'mission',
            'goals',
            'objectives',
            'latestQuestions',
            'levels',
            'partners',
            'carousel'
        ));
    }

    public function announcements()
    {
        // Logged-in users only
        if (!session('usr_id')) {
            return redirect('/');
        }

        $announcements = DB::table('announcements')
            ->join('users', 'users.usr_id', 'announcements.ann_created_by')
            ->where('ann_active', '=', '1')
            ->orderBy('ann_date_created', 'DESC')
            ->get();

        return view('homepage.announcements', compact('announcements'));
    }

    public function about()
    {
        $about = DB::table('homepage_about')
            ->where('about_active', 1)
            ->first();

        return view('homepage.about', compact('about'));
    }

    public function vision_mission()
    {
        $vision = DB::table('homepage_vision')->where('vis_active', 1)->first();
        $mission = DB::table('homepage_mission')->where('mis_active', 1)->first();

        return view('homepage.vision_mission', compact('vision', 'mission'));
    }

    public function goals_objectives()
    {
        $goals = DB::table('homepage_goals')->where('goals_active', 1)->first();
        $objectives = DB::table('homepage_objectives')->where('obj_active', 1)->first();

        return view('homepage.goals_objectives', compact('goals', 'objectives'));
    }

    public function board_members()
    {
        $members = DB::table('users')
            ->join('positions', 'users.pos_id', '=', 'positions.pos_id')
            ->where('users.usr_active', 1)
            ->where('positions.pos_active', 1)
            ->whereIn('positions.pos_id', [1, 2, 3, 4, 5, 6])
            ->select(
                'users.usr_id',
                'users.usr_first_name',
                'users.usr_middle_name',
                'users.usr_last_name',
                'positions.pos_id',
                'positions.pos_name'
            )
            ->orderBy('positions.pos_id', 'asc')
            ->orderBy('users.usr_last_name', 'asc')
            ->orderBy('users.usr_first_name', 'asc')
            ->get();

        $levels = $members->groupBy('pos_id');

        return view('homepage.board_members', compact('levels'));
    }

    public function partners()
    {
        $partners = DB::table('homepage_partners')
            ->where('prt_active', 1)
            ->orderBy('prt_title', 'asc')
            ->get();

        return view('homepage.partners', compact('partners'));
    }

    public function attorney_ask()
    {
        return view('homepage.attorney_ask');
    }

    public function attorney_ask_submit(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'question' => 'required|string|max:2000',
        ], [
            'question.required' => 'Please type your question first.',
            'question.max' => 'Your question must not be more than 2000 characters.',
        ]);

        if ($validator->fails()) {
            alert()->error('Invalid Input', $validator->errors()->first());
            return redirect()->back()->withInput();
        }

        $question = mb_strtoupper(trim($request->question), 'UTF-8');

        if ($question === '') {
            alert()->error('Invalid Input', 'Please type your question first.');
            return redirect()->back();
        }

        $usrId = session('usr_id');
        $isLoggedIn = !empty($usrId);

        // Logged in: anonymous only if the box is checked (usr_id is still saved)
        // Not logged in: always anonymous, usr_id = null
        $isAnonymous = $isLoggedIn ? ($request->has('is_anonymous') ? 1 : 0) : 1;

        DB::table('homepage_questions')->insert([
            'que_uuid' => generateuuid(),
            'usr_id' => $isLoggedIn ? $usrId : null,
            'que_is_anonymous' => $isAnonymous,
            'que_question' => $question,
            'que_status' => 'FOR APPROVAL',
            'que_active' => 1,
            'que_date_created' => Carbon::now(),
            'que_created_by' => $isLoggedIn ? $usrId : null,
        ]);

        if ($isLoggedIn) {
            logUserActivity('Itanong mo kay Attorney', 'Submitted a question for approval.');
        }

        alert()->success('Question Submitted', 'Thank you! Your question will be posted once it has been reviewed.');

        return redirect()->back();
    }

    public function attorney_my_questions()
    {
        $usrId = session('usr_id');

        if (empty($usrId)) {
            alert()->error('Login Required', 'Please log in to view your questions.');
            return redirect('/');
        }

        $questions = DB::table('homepage_questions')
            ->where('que_created_by', '=', $usrId)
            ->select(
                'que_id',
                'que_question',
                'que_answer',
                'que_video_link',
                'que_status',
                'que_date_created',
                'que_date_answered'
            )
            ->orderBy('que_date_created', 'desc')
            ->get();

        return response()
            ->view('homepage.attorney_my_questions', compact('questions'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function attorney_answers()
    {
        if (empty(session('usr_id'))) {
            alert()->error('Login Required', 'Please log in to view this page.');
            return redirect('/');
        }

        $questions = DB::table('homepage_questions')
            ->leftJoin('users', 'homepage_questions.usr_id', '=', 'users.usr_id')
            ->where('homepage_questions.que_status', '=', 'APPROVED')
            ->where('homepage_questions.que_active', '=', 1)
            ->select(
                'homepage_questions.que_id',
                'homepage_questions.que_question',
                'homepage_questions.que_answer',
                'homepage_questions.que_video_link',
                'homepage_questions.que_date_created',
                'homepage_questions.que_date_answered',
                'users.usr_first_name',
                'users.usr_last_name',
                DB::raw('CASE
                    WHEN homepage_questions.que_is_anonymous = 1
                        OR homepage_questions.usr_id IS NULL
                        OR homepage_questions.usr_id = 0
                    THEN 1 ELSE 0 END AS is_anonymous')
            )
            ->orderBy('homepage_questions.que_date_answered', 'desc')
            ->get();

        return response()
            ->view('homepage.attorney_answers', compact('questions'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    // START REGISTRATION
    public function client_registration()
    {
        $regions = DB::table('location_regions')->orderBy('reg_name')->get();
        $address_labels = DB::table('addresses')->orderBy('add_name')->get();

        return view('homepage.registration', compact('regions', 'address_labels'));
    }

    public function client_registration_save(Request $request)
    {
        $request->validate([
            'usr_first_name' => 'required|string|max:100',
            'usr_middle_name' => 'nullable|string|max:100',
            'usr_last_name' => 'required|string|max:100',
            'usr_birth_date' => 'required|date|before:today',
            'usr_gender' => 'required|in:MALE,FEMALE',
            'usr_civil_status' => 'required|in:SINGLE,MARRIED,DIVORCED,SEPARATED,WIDOWED',
            'usr_industry_sector' => 'required|in:GOVERNMENT,PRIVATE',
            'usr_employment_status' => 'required|in:UNEMPLOYED,EMPLOYED,RETIRED',
            'usr_job_title' => 'nullable|string|max:150',
            'usr_image_path' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'usr_front_valid_id' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'usr_back_valid_id' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'usr_email' => 'required|email|max:150|unique:users,usr_email',
            'usr_mobile' => ['required', 'regex:/^9\d{9}$/', 'unique:users,usr_mobile'],
            'usr_password' => 'required|string|min:8|confirmed',
            // address (only 1)
            'add_id' => 'required|integer|exists:addresses,add_id',
            'street' => 'nullable|string|max:255',
            'region' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'municipality' => 'required|string|max:100',
            'barangay' => 'required|string|max:100',
        ]);

        $save = function ($file, $folder) {
            $dir = public_path("images/{$folder}");
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = generateuuid() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $name);
            return $name; // filename only; folder is implied by column (users / ids)
        };

        DB::transaction(function () use ($request, $save) {
            $usr_id = DB::table('users')->insertGetId([
                'usr_uuid' => generateuuid(),
                'usr_first_name' => strtoupper(trim($request->usr_first_name)),
                'usr_middle_name' => $request->usr_middle_name ? strtoupper(trim($request->usr_middle_name)) : null,
                'usr_last_name' => strtoupper(trim($request->usr_last_name)),
                'usr_email' => strtolower(trim($request->usr_email)),
                'usr_mobile' => $request->usr_mobile,
                'usr_password' => md5($request->usr_password),
                'utyp_id' => 3, // client
                'usr_birth_date' => $request->usr_birth_date,
                'usr_gender' => strtoupper($request->usr_gender),
                'usr_civil_status' => strtoupper($request->usr_civil_status),
                'usr_industry_sector' => strtoupper($request->usr_industry_sector),
                'usr_employment_status' => strtoupper($request->usr_employment_status),
                'usr_job_title' => $request->usr_job_title ? strtoupper(trim($request->usr_job_title)) : null, // blank if none
                'usr_image_path' => $save($request->file('usr_image_path'), 'users'),
                'usr_front_valid_id' => $save($request->file('usr_front_valid_id'), 'ids'),
                'usr_back_valid_id' => $save($request->file('usr_back_valid_id'), 'ids'),
                'usr_date_created' => Carbon::now(),
                'usr_activation_status' => 0,
                'usr_active' => 1,
            ], 'usr_id');

            DB::table('user_addresses')->insert([
                'uadd_uuid' => generateuuid(),
                'usr_id' => $usr_id,
                'add_id' => $request->add_id,
                'uadd_street' => normalizeAddressStreet($request->street),
                'uadd_barangay' => strtoupper($request->barangay),
                'uadd_city' => strtoupper($request->municipality),
                'uadd_province' => strtoupper($request->province),
                'uadd_region' => strtoupper($request->region),
                'uadd_active' => 1,
            ]);
        });

        return back()->with('successMessage', 'Registration submitted successfully. Please wait for the admin\'s approval.');
    }
    // END REGISTRATION
}