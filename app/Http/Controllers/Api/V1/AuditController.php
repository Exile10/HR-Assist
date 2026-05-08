<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Audit\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('audit.view'), 403);

        return response()->json([
            'data' => AuditLog::query()
                ->with('actor:id,first_name,last_name,email')
                ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
                ->when($request->filled('actor_id'), fn ($q) => $q->where('actor_user_id', $request->integer('actor_id')))
                ->when($request->filled('subject_type'), fn ($q) => $q->where('subject_type', $request->string('subject_type')))
                ->orderByDesc('id')
                ->paginate(50),
        ]);
    }

    public function verifyChain(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('audit.view'), 403);
        $bad = $this->audit->verifyChain();

        return response()->json([
            'ok'             => $bad === null,
            'first_bad_id'   => $bad,
            'message'        => $bad === null ? 'Audit chain intact.' : "Chain breaks at id {$bad}.",
        ]);
    }

    /** Export legal-evidence bundle for a subject. */
    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasPermission('audit.export'), 403);

        $request->validate([
            'subject_type' => ['required', 'string'],
            'subject_id'   => ['required', 'integer'],
        ]);

        $rows = AuditLog::where('subject_type', $request->string('subject_type'))
            ->where('subject_id', $request->integer('subject_id'))
            ->orderBy('id')
            ->get();

        $filename = sprintf('audit-evidence-%s-%d-%s.json',
            class_basename($request->string('subject_type')),
            $request->integer('subject_id'),
            now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($rows) {
            echo $rows->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }
}
