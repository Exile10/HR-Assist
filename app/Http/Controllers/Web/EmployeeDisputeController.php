<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\WorkExperience;
use App\Notifications\DisputeRaisedNotification;
use App\Services\Audit\AuditService;
use Illuminate\Http\Request;

class EmployeeDisputeController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function create(Request $request, WorkExperience $experience)
    {
        $this->authorizeEmployee($request, $experience);
        $experience->load('company:id,uuid,legal_name');
        return view('employee.disputes.create', compact('experience'));
    }

    public function store(Request $request, WorkExperience $experience)
    {
        $this->authorizeEmployee($request, $experience);
        $request->validate([
            'subject'     => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:5000'],
        ]);

        $dispute = Dispute::create([
            'work_experience_id' => $experience->id,
            'raised_by_user_id'  => $request->user()->id,
            'subject'            => $request->string('subject'),
            'description'        => $request->string('description'),
            'status'             => 'open',
        ]);

        $this->audit->record('dispute.create', $request->user(), $dispute, null, $dispute->toArray());

        // Notify Head HRs of the company
        $experience->company?->headHrProfiles()
            ->where('status', 'active')->with('user')->get()
            ->each(fn ($p) => $p->user?->notify(new DisputeRaisedNotification($dispute)));

        return redirect()->route('me.disputes')->with('status', 'Dispute submitted. The company HR has been notified.');
    }

    private function authorizeEmployee(Request $request, WorkExperience $experience): void
    {
        $userNid = $request->user()->national_id;
        abort_unless($userNid && \App\Support\KenyanNationalId::equals($userNid, $experience->national_id),
            403, 'You can only dispute records linked to your own National ID.');
    }
}
