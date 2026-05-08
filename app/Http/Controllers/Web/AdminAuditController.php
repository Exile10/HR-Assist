<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Audit\AuditService;
use Illuminate\Http\Request;

class AdminAuditController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request)
    {
        $logs = AuditLog::query()
            ->with('actor:id,first_name,last_name,email')
            ->when($request->filled('action'),
                fn ($q) => $q->where('action', 'like', '%' . $request->string('action') . '%'))
            ->when($request->filled('actor'),
                fn ($q) => $q->whereHas('actor', fn ($w) => $w->where('email', 'like', '%' . $request->string('actor') . '%')))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.audit.index', compact('logs'));
    }

    public function verify()
    {
        $bad = $this->audit->verifyChain();
        return back()->with('status',
            $bad === null ? 'Audit chain intact ✓' : "⚠ Chain broken at row id {$bad}");
    }
}
