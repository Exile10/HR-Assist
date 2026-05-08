<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FraudFlag;
use App\Services\Audit\AuditService;
use Illuminate\Http\Request;

class AdminFraudController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request)
    {
        $flags = FraudFlag::query()
            ->with(['raiser:id,first_name,last_name,email','assignee:id,first_name,last_name,email'])
            ->when($request->filled('status'),   fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('severity'), fn ($q) => $q->where('severity', $request->string('severity')))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.fraud.index', compact('flags'));
    }

    public function show(FraudFlag $flag)
    {
        $flag->load(['raiser','assignee','resolver','subject']);
        return view('admin.fraud.show', compact('flag'));
    }

    public function update(Request $request, FraudFlag $flag)
    {
        $request->validate([
            'action' => ['required', 'in:investigate,confirm,dismiss'],
            'notes'  => ['nullable', 'string', 'max:5000'],
        ]);

        $before = $flag->toArray();

        $flag->update(match ($request->string('action')->toString()) {
            'investigate' => [
                'status'      => 'investigating',
                'assigned_to' => $request->user()->id,
            ],
            'confirm' => [
                'status'           => 'confirmed',
                'resolved_by'      => $request->user()->id,
                'resolved_at'      => now(),
                'resolution_notes' => $request->string('notes')->toString(),
            ],
            'dismiss' => [
                'status'           => 'dismissed',
                'resolved_by'      => $request->user()->id,
                'resolved_at'      => now(),
                'resolution_notes' => $request->string('notes')->toString(),
            ],
        });

        $this->audit->record(
            'fraud.' . $request->string('action'),
            $request->user(), $flag, $before, $flag->fresh()->toArray()
        );

        return back()->with('status', 'Flag updated.');
    }
}
