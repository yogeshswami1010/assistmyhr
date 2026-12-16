<?php

namespace App\Http\Controllers\Admin;

use App\JobApplication;
use App\Services\Trustii;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminTrustiiController extends AdminBaseController
{
    public function check(Request $request, int $id, Trustii $trustii)
    {
        abort_unless($trustii->allowed($this->user), 403);
        $application = JobApplication::findOrFail($id);
        $key = ['tenant_id' => config('trustii.tenant'), 'application_id' => $id];
        $checks = DB::table('trustii_checks')->where($key);
        $check = $checks->first();

        if ($request->input('action') === 'refresh') {
            abort_unless($check?->inquiry_id, 409);
            try {
                $status = $trustii->status($check->inquiry_id);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Could not refresh Trustii. Try again later.'], 502);
            }
            $checks->update(['status' => $status, 'updated_at' => now()]);
            return response()->json(['status' => $status]);
        }

        $request->validate(['action' => 'required|in:invite', 'email' => 'required|email']);
        abort_unless($request->email === $application->email && filled($application->full_name), 422);

        if ($check || !$checks->insertOrIgnore($key + [
            'requested_by' => $this->user->id, 'package_id' => config('trustii.package'),
            'status' => 'Sending', 'created_at' => now(), 'updated_at' => now(),
        ])) {
            return response()->json(['message' => 'Check already requested. Reopen the profile.'], 409);
        }

        try {
            $inquiry = $trustii->invite($application->full_name, $application->email);
        } catch (\Exception $e) {
            $checks->update(['status' => 'Unconfirmed', 'updated_at' => now()]);
            return response()->json(['message' => 'Delivery uncertain. Verify in Trustii before retrying.'], 502);
        }

        if (!$inquiry) {
            $checks->delete();
            return response()->json(['message' => 'Trustii rejected the request. Check candidate details and configuration.'], 422);
        }

        $checks->update(['inquiry_id' => $inquiry, 'status' => 'Pending', 'updated_at' => now()]);
        return response()->json(['status' => 'Pending']);
    }
}
