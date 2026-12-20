<?php

namespace App\Http\Controllers\API\Rider;

use App\Http\Controllers\Controller;
use App\Http\Requests\DriverCashSubmissionRequest;
use App\Http\Resources\DriverCashSubmissionResource;
use App\Repositories\DriverCashSubmissionRepository;
use Illuminate\Http\Request;

/**
 * Bank deposits of collected cash, from the rider app.
 */
class CashSubmissionController extends Controller
{
    /** Cash summary and the rider's deposits, newest first. */
    public function index(Request $request)
    {
        $driver = auth()->user()->driver;
        $submissions = $driver->cashSubmissions()->latest('id')->paginate($request->integer('per_page', 20));

        return $this->json('cash deposits', [
            'cash_in_hand' => (float) $driver->total_cash_collected,
            'due_amount' => $driver->claimableCashAmount(),
            'pending_amount' => (float) $driver->cashSubmissions()->where('status', 'pending')->sum('amount'),
            'total_submitted' => (float) $driver->cash_send_admin,
            'total' => $submissions->total(),
            'submissions' => DriverCashSubmissionResource::collection($submissions),
        ]);
    }

    public function store(DriverCashSubmissionRequest $request)
    {
        $submission = DriverCashSubmissionRepository::storeByRequest($request);

        return $this->json(__('Cash deposit submitted for verification'), [
            'submission' => DriverCashSubmissionResource::make($submission),
        ]);
    }

    /** One deposit, only if it belongs to this rider. */
    public function show(int $submission)
    {
        $item = auth()->user()->driver->cashSubmissions()->find($submission);

        if (! $item) {
            return $this->json(__('Deposit not found'), [], 404);
        }

        return $this->json('cash deposit', [
            'submission' => DriverCashSubmissionResource::make($item),
        ]);
    }

    /** Kept for older app builds that call /cash-history. */
    public function history(Request $request)
    {
        return $this->index($request);
    }
}
