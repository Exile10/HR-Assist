<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FraudFlag;
use App\Services\Audit\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FraudController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('fraud.investigate'), 403);

        return response()->json([
            'data' => FraudFlag::query()
                ->with(['raiser:id,first_name,last_name,email', 'assignee:id,first_name,last_name,email'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('severity'), fn ($q) => $q->where('severity', $request->string('severity')))
                ->orderByDesc('created_at')
                ->paginate(25),
        ]);
    }

    public function assign(Request $request, FraudFlag $flag): JsonResponse
    {
        abort_unless($request->user()->hasPermission('fraud.investigate'), 403);
        $request->validate(['assignee_id' => ['required', 'integer', 'exists:users,id']]);

        $before = $flag->toArray();
        $flag->update(['assigned_to' => $request->integer('assignee_id'), 'status' => 'investigating']);
        $this->audit->record('fraud.assign', $request->user(), $flag, $before, $flag->fresh()->toArray());

        return response()->json(['data' => $flag->refresh()]);
    }

    public function resolve(Request $request, FraudFlag $flag): JsonResponse
    {
        abort_unless($request->user()->hasPermission('fraud.resolve'), 403);
        $request->validate([
            'outcome' => ['required', 'in:confirmed,dismissed'],
            'notes'   => ['nullable', 'string', 'max:5000'],
        ]);

        $before = $flag->toArray();
        $flag->update([
            'status'           => $request->string('outcome'),
            'resolved_by'      => $request->user()->id,
            'resolved_at'      => now(),
            'resolution_notes' => $request->string('notes'),
        ]);
        $this->audit->record('fraud.resolve', $request->user(), $flag, $before, $flag->fresh()->toArray());

        return response()->json(['data' => $flag->refresh()]);
    }
}
