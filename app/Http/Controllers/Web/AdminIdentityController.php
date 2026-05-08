<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\EmployeeProfile;
use App\Models\NationalIdVerification;
use App\Models\User;
use App\Services\Identity\IdentityClaimService;
use App\Services\NationalId\NationalIdClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminIdentityController extends Controller
{
    public function __construct(
        private readonly IdentityClaimService $claims,
        private readonly NationalIdClient     $nrb,
    ) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString() ?: 'pending';
        $claims = EmployeeProfile::query()
            ->where('claim_status', $status)
            ->with(['user', 'employee'])
            ->latest('claimed_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.identity.index', compact('claims', 'status'));
    }

    public function show(EmployeeProfile $claim)
    {
        $claim->load(['user', 'employee']);
        $photo = Attachment::where('attachable_type', User::class)
            ->where('attachable_id', $claim->user_id)
            ->where('file_discarded', false)
            ->where('metadata->purpose', 'id_proof')
            ->latest('id')
            ->first();

        $latestNrb = NationalIdVerification::query()
            ->where('national_id', $claim->employee->national_id)
            ->where('requested_by', auth()->id())
            ->latest('id')
            ->first();

        return view('admin.identity.show', compact('claim', 'photo', 'latestNrb'));
    }

    /** Run a fresh Korapay verification against the claim. */
    public function verifyNrb(Request $request, EmployeeProfile $claim)
    {
        $claim->load(['user', 'employee']);

        $result = $this->nrb->lookup(
            $claim->employee->national_id,
            $claim->user->first_name,
            $claim->user->last_name,
            $request->user(),
        );

        $msg = match ($result['status']) {
            'success'        => 'NRB verified ✓ Identity matches.',
            'mismatch'       => 'NRB returned a NAME MISMATCH — review carefully before approving.',
            'not_found'      => 'NRB has no record of that National ID.',
            'invalid_format' => 'National ID format is invalid.',
            default          => 'NRB call failed: ' . ($result['message'] ?? 'unknown error'),
        };

        return redirect()->route('admin.identity.show', $claim)->with('status', $msg);
    }

    /** Stream the ID photo (only while pending — discarded after review). */
    public function photo(EmployeeProfile $claim): StreamedResponse
    {
        abort_unless($claim->claim_status === 'pending', 410, 'Photo no longer available.');
        $att = Attachment::where('attachable_type', User::class)
            ->where('attachable_id', $claim->user_id)
            ->where('file_discarded', false)
            ->where('metadata->purpose', 'id_proof')
            ->latest('id')
            ->firstOrFail();

        abort_unless(Storage::disk($att->disk)->exists($att->path), 410, 'File missing.');

        return Storage::disk($att->disk)->response($att->path, $att->original_name, [
            'Content-Type'        => $att->mime_type ?? 'application/octet-stream',
            'Cache-Control'       => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, EmployeeProfile $claim)
    {
        $this->claims->approve($claim, $request->user());
        return redirect()->route('admin.identity.index')->with('status', 'Claim approved. Photo has been discarded.');
    }

    public function reject(Request $request, EmployeeProfile $claim)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->claims->reject($claim, $request->user(), $request->string('reason')->toString());
        return redirect()->route('admin.identity.index')->with('status', 'Claim rejected. Photo has been discarded.');
    }
}
