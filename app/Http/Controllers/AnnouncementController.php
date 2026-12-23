<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Session;
use Carbon\Carbon;
use DB;

class AnnouncementController extends Controller
{
    public function save(Request $request)
    {
        $request->validate([
            'ann_title' => 'required|string',
            'ann_content' => 'required|string',
            'ann_category' => 'required|in:GENERAL,THERAPIST,CLIENT',
            'branch_id' => 'required|integer|exists:branches,branch_id',
        ]);

        // Title and content are always stored in ALL CAPS
        $ann_title = mb_strtoupper($request->ann_title, 'UTF-8');
        $ann_content = mb_strtoupper($request->ann_content, 'UTF-8');
        $ann_category = $request->ann_category;

        $sessionBranchId = session('branch_id');

        // branch_id = 1 ("ALL") can choose any branch; everyone else is forced to their own
        $branch_id = $sessionBranchId == 1 ? $request->branch_id : $sessionBranchId;

        $ann_image = $request->file('ann_image');

        if (isset($ann_image)) {
            $validator = Validator::make($request->all(), [
                'ann_image' => 'required|image|mimes:jpeg,jpg,png|max:3072',
            ]);

            if ($validator->fails()) {
                alert()->warning('Invalid image attachment', 'Attached image is either more thyan 3MB or does not conform with allowed file types.');
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $file_uuid = generateuuid();
            $extension = strtolower($ann_image->getClientOriginalExtension());
            $fileName = $file_uuid . '.' . $extension;

            // Compress the image (same approach as savePartnerImage), then store it on the public disk
            $imageData = null;

            if ($extension === 'png') {
                $source = @imagecreatefrompng($ann_image->getPathname());

                if ($source) {
                    if (imageistruecolor($source) === false) {
                        imagepalettetotruecolor($source);
                    }

                    // keep transparency
                    imagealphablending($source, false);
                    imagesavealpha($source, true);

                    ob_start();
                    imagepng($source, null, 7); // compress PNG
                    $imageData = ob_get_clean();
                    imagedestroy($source);
                }
            } else {
                $source = @imagecreatefromjpeg($ann_image->getPathname());

                if ($source) {
                    ob_start();
                    imagejpeg($source, null, 75); // compress JPEG
                    $imageData = ob_get_clean();
                    imagedestroy($source);
                }
            }

            // Fall back to the original file if compression was not possible
            if (!$imageData) {
                $imageData = file_get_contents($ann_image->getPathname());
            }

            Storage::disk('public')->put('/images/announcements/' . $fileName, $imageData);

            DB::table('announcements')
                ->insert([
                    'ann_uuid' => $file_uuid,
                    'branch_id' => $branch_id,
                    'ann_title' => $ann_title,
                    'ann_content' => $ann_content,
                    'ann_category' => $ann_category,
                    'ann_image' => $fileName,
                    'ann_date_created' => Carbon::now(),
                    'ann_created_by' => session('usr_id')
                ]);

        } else {
            DB::table('announcements')
                ->insert([
                    'ann_uuid' => generateuuid(),
                    'branch_id' => $branch_id,
                    'ann_title' => $ann_title,
                    'ann_content' => $ann_content,
                    'ann_category' => $ann_category,
                    'ann_image' => $ann_image,
                    'ann_date_created' => Carbon::now(),
                    'ann_created_by' => session('usr_id')
                ]);

        }

        alert()->success('Success', 'Announcement has been successfully posted.');
        return redirect()->action([AdminController::class, 'home']);
    }

    public function delete($ann_uuid)
    {
        DB::table('announcements')
            ->where('ann_uuid', '=', $ann_uuid)
            ->update([
                'ann_date_modified' => Carbon::now(),
                'ann_modified_by' => session('usr_id'),
                'ann_active' => '0'
            ]);

        alert()->success('Success', 'Announcement has been successfully deleted.');
        return redirect()->action([AdminController::class, 'home']);
    }
}