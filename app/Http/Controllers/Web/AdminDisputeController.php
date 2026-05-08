<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Notifications\DisputeRaisedNotification;
use App\Services\Audit\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminDisputeController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();

        $disputes = Dispute::query()
            ->with([
                'workExperience.company:id,uuid,legal_name',
                'raisedBy:id,first_name,last_name,email',
                'reviewer:id,first_name,last_name,email',
            ])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("FIELD(status,'open','under_review','upheld','rejected','withdrawn')")
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $counts = Dispute::query()
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        return view('admin.disputes.index', compact('disputes', 'status', 'counts'));
    }

    public function show(Dispute $dispute)
    {
        $dispute->load([
            'workExperience.company',
            'workExperience.department',
            'workExperience.termination',
            'raisedBy',
            'reviewer',
        ]);
        return view('admin.disputes.show', compact('dispute'));
    }

    public function review(Request $request, Dispute $dispute)
    {
        abort_if($dispute->status !== 'open', 422, 'Already under review.');
        $dispute->update(['status' => 'under_review', 'reviewed_by' => $request->user()->id]);
        $this->audit->record('dispute.under_review', $request->user(), $dispute);
        return back()->with('status', 'Dispute marked as under review.');
    }

    public function resolve(Request $request, Dispute $dispute)
    {
        $request->validate([
            'outcome'    => ['required', Rule::in(['upheld', 'rejected'])],
            'resolution' => ['required', 'string', 'max:5000'],
        ]);

        if (in_array($dispute->status, ['upheld', 'rejected', 'withdrawn'])) {
            return back()->withErrors(['outcome' => 'This dispute is already resolved.']);
        }

        $before = $dispute->toArray();
        $dispute->update([
            'status'      => $request->string('outcome'),
            'reviewed_by' => $request->user()->id,
            'resolution'  => $request->string('resolution'),
            'resolved_at' => now(),
        ]);

        $this->audit->record('dispute.resolve', $request->user(), $dispute, $before, $dispute->fresh()->toArray());

        // Notify the raiser of the outcome
        $dispute->raisedBy?->notify(new DisputeRaisedNotification($dispute->fresh()));

        return redirect()->route('admin.disputes.show', $dispute)
            ->with('status', 'Dispute resolved.');
    }
}
