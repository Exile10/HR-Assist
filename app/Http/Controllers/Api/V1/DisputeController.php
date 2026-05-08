<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\WorkExperience;
use App\Notifications\DisputeRaisedNotification;
use App\Services\Audit\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $q = Dispute::query()
            ->with(['workExperience.company:id,uuid,legal_name', 'raisedBy:id,first_name,last_name,email'])
            ->when(!$user->isSystemAdmin() && !$user->hasPermission('audit.view'),
                fn ($qq) => $qq->where('raised_by_user_id', $user->id))
            ->orderByDesc('created_at');

        return response()->json(['data' => $q->paginate(25)]);
    }

    public function store(Request $request, WorkExperience $experience): JsonResponse
    {
        abort_unless($request->user()->hasPermission('dispute.create'), 403);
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

        // Notify the company's Head HR(s)
        $experience->company->headHrProfiles()->where('status', 'active')->with('user')->get()
            ->each(fn ($p) => $p->user?->notify(new DisputeRaisedNotification($dispute)));

        return response()->json(['data' => $dispute], 201);
    }

    public function resolve(Request $request, Dispute $dispute): JsonResponse
    {
        abort_unless($request->user()->hasPermission('audit.view'), 403);
        $request->validate([
            'outcome'    => ['required', 'in:upheld,rejected,withdrawn'],
            'resolution' => ['required', 'string', 'max:5000'],
        ]);

        $before = $dispute->toArray();
        $dispute->update([
            'status'      => $request->string('outcome'),
            'reviewed_by' => $request->user()->id,
            'resolution'  => $request->string('resolution'),
            'resolved_at' => now(),
        ]);

        $this->audit->record('dispute.resolve', $request->user(), $dispute, $before, $dispute->fresh()->toArray());
        return response()->json(['data' => $dispute->refresh()]);
    }
}
