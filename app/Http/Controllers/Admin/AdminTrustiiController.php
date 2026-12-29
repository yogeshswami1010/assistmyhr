<?php

namespace App\Http\Controllers\Admin;

use App\JobApplication;
use App\Services\Trustii;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminTrustiiController extends AdminBaseController
{
    public function index(Trustii $trustii)
    {
        abort_unless($this->user->cans('view_job_applications'), 403);
        $this->pageTitle = 'Trustii Background Checks';
        $this->unavailableReason = $trustii->unavailableReason($this->user);

        if ($this->unavailableReason === null) {
            $this->checks = JobApplication::query()
                ->join('trustii_checks as checks', 'checks.application_id', '=', 'job_applications.id')
                ->where('checks.tenant_id', $trustii->tenantId())
                ->orderByDesc('checks.updated_at')
                ->orderByDesc('checks.id')
                ->paginate(25, ['job_applications.id', 'job_applications.full_name', 'checks.status as check_status', 'checks.updated_at as checked_at', 'checks.inquiry_id'])
                ->through(function ($check) {
                    $check->checked_at = $this->checkedAt($check->checked_at);
                    return $check;
                })
                ->appends(tenant_parameters());
        }

        return view('admin.trustii.index', $this->data);
    }

    private function checkedAt(?string $time): string
    {
        return $time ? \Illuminate\Support\Carbon::parse($time, 'UTC')
            ->timezone($this->global->timezone ?? 'UTC')->format('M j, Y g:i A T') : '-';
    }

    private function documentInquiry(int $id, Trustii $trustii): string
    {
        abort_if($trustii->unavailableReason($this->user) !== null, 403);
        JobApplication::findOrFail($id);
        $inquiry = DB::table('trustii_checks')->where('tenant_id', $trustii->tenantId())
            ->where('application_id', $id)->whereIn('status', ['Submitted', 'Completed'])->value('inquiry_id');
        abort_unless(\Illuminate\Support\Str::isUuid($inquiry), 404);

        return $inquiry;
    }

    public function documents(int $id, Trustii $trustii)
    {
        $inquiry = $this->documentInquiry($id, $trustii);
        try {
            $documents = $trustii->submittedDocuments($inquiry);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Could not load documents from Trustii. Check access or try again later.'], 502);
        }

        $files = [];
        foreach ($documents ?? [] as $file => $key) {
            $files[] = [
                'label' => $key,
                'url' => tenant_route('admin.trustii.document', ['id' => $id, 'file' => $file]),
            ];
        }

        return response()->json([
            'files' => $files,
            'available' => $documents !== null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function document(int $id, string $file, Trustii $trustii)
    {
        $inquiry = $this->documentInquiry($id, $trustii);
        try {
            $response = $trustii->document($inquiry, $file);
        } catch (\Exception $e) {
            return response('Trustii could not provide this document. Check access or try again later.', 502);
        }
        if (!$response) {
            return response('This document is unavailable in Trustii. Some documents are released only after completion.', 404);
        }

        $type = strtolower(trim(explode(';', $response->header('Content-Type'))[0]));
        $extension = match ($type) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            default => null,
        };
        abort_unless($extension, 415);
        $disposition = in_array($extension, ['doc', 'docx'], true) ? 'attachment' : 'inline';

        return response()->stream(function () use ($response) {
            $stream = $response->toPsrResponse()->getBody();
            try {
                while (!$stream->eof()) {
                    echo $stream->read(65536);
                }
            } finally {
                $stream->close();
            }
        }, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => $disposition.'; filename="trustii-document.'.$extension.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'; base-uri 'none'",
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function check(Request $request, int $id, Trustii $trustii)
    {
        abort_if($trustii->unavailableReason($this->user) !== null, 403);
        $application = JobApplication::findOrFail($id);
        $key = ['tenant_id' => $trustii->tenantId(), 'application_id' => $id];
        $checks = DB::table('trustii_checks')->where($key);
        $check = (clone $checks)->first();

        if ($request->input('action') === 'refresh') {
            abort_unless($check?->inquiry_id, 409);
            try {
                $status = $trustii->status($check->inquiry_id);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Could not refresh Trustii. Try again later.'], 502);
            }
            $trustii->trackInquiry($check->inquiry_id);
            (clone $checks)->where('status', $check->status)->update(['status' => $status, 'updated_at' => now()]);
            $latest = $checks->first(['status', 'updated_at']);
            abort_unless($latest, 409);
            return response()->json(['status' => $latest->status, 'checked_at' => $this->checkedAt($latest->updated_at)]);
        }

        $request->validate(['action' => 'required|in:invite', 'email' => 'required|email']);
        abort_unless($request->email === $application->email && filled($application->full_name), 422);

        if ($check || !$checks->insertOrIgnore($key + [
            'requested_by' => $this->user->id, 'package_id' => $trustii->packageId(),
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
        $trustii->trackInquiry($inquiry);
        return response()->json(['status' => 'Pending']);
    }
}
