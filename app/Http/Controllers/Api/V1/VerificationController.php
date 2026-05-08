<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Rules\KenyanNationalIdRule;
use App\Services\Verification\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationService $svc) {}

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'national_id' => ['required', 'string', new KenyanNationalIdRule()],
            'purpose'     => ['nullable', 'in:hiring,audit,legal,self,other'],
        ]);

        $report = $this->svc->report(
            $request->string('national_id'),
            $request->user(),
            $request->string('purpose')->toString() ?: 'self',
        );

        return response()->json($report);
    }

    public function selfHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->national_id, 403, 'Your account is not linked to a National ID.');

        return response()->json($this->svc->report($user->national_id, $user, 'self'));
    }
}
