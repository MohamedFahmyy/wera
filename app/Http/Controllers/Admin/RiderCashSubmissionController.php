<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverCashSubmission;
use App\Repositories\DriverCashSubmissionRepository;
use Illuminate\Http\Request;

/**
 * Riders' bank deposits of collected cash, for the admin to verify.
 */
class RiderCashSubmissionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->status;
        $search = $request->search;

        $submissions = DriverCashSubmission::with('driver.user')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('transaction_id', 'like', "%$search%")
                        ->orWhere('bank_name', 'like', "%$search%")
                        ->orWhereHas('driver.user', fn ($u) => $u->where('name', 'like', "%$search%")
                            ->orWhere('last_name', 'like', "%$search%")
                            ->orWhere('phone', 'like', "%$search%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $pendingCount = DriverCashSubmission::where('status', 'pending')->count();

        return view('admin.rider.cash-submission.index', compact('submissions', 'pendingCount'));
    }

    public function show(DriverCashSubmission $submission)
    {
        $submission->load('driver.user', 'approvedBy');

        return view('admin.rider.cash-submission.show', compact('submission'));
    }

    public function update(DriverCashSubmission $submission, Request $request)
    {
        $request->validate([
            'status' => 'required|in:approved,denied',
            'reason' => 'required_if:status,denied|nullable|string|max:500',
        ], [
            'reason.required_if' => __('Please tell the rider why the deposit was rejected.'),
        ]);

        if ($submission->status !== 'pending') {
            return back()->with('error', __('This deposit has already been reviewed.'));
        }

        DriverCashSubmissionRepository::updateStatus($submission, $request);

        return back()->withSuccess($request->status === 'approved'
            ? __('Cash deposit approved')
            : __('Cash deposit rejected'));
    }
}
