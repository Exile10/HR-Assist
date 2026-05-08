<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Services\Verification\VerificationService;
use Illuminate\Http\Request;

class EmployeeDashboardController extends Controller
{
    public function __construct(private readonly VerificationService $svc) {}

    public function dashboard(Request $request)
    {
        $user = $request->user();

        if (!$user->national_id) {
            return view('employee.no-id');
        }

        $report = $this->svc->report($user->national_id, $user, 'self');
        return view('employee.dashboard', compact('report'));
    }

    public function disputes(Request $request)
    {
        $disputes = Dispute::where('raised_by_user_id', $request->user()->id)
            ->with('workExperience.company:id,legal_name')
            ->latest()->paginate(20);

        return view('employee.disputes', compact('disputes'));
    }
}
