<?php

namespace App\Services\Identity;

use App\Models\Attachment;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Support\KenyanNationalId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles a user's claim that a National ID belongs to them.
 *
 * Flow:
 *   1. user uploads ID photo + sets/changes their national_id (while NID is unlocked)
 *   2. claim moves to `pending`; an Attachment row stores the file
 *   3. admin reviews via /admin/identity-claims
 *   4. on approve: NID is locked, photo file is shredded from disk (Attachment row keeps audit metadata, file_discarded=true)
 *   5. on reject: photo also shredded, user can retry
 */
class IdentityClaimService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Submit a claim. Persists the photo, links user→employee, marks pending.
     */
    public function submit(User $user, string $nationalId, UploadedFile $photo): EmployeeProfile
    {
        $nid = KenyanNationalId::normalize($nationalId);

        return DB::transaction(function () use ($user, $nid, $photo) {
            if ($user->isNidLocked() && !KenyanNationalId::equals($user->national_id, $nid)) {
                throw new \DomainException('Your National ID is locked after verification and cannot be changed.');
            }

            // Upsert canonical employee record
            $employee = Employee::firstOrCreate(
                ['national_id' => $nid],
                [
                    'first_name'          => $user->first_name,
                    'last_name'           => $user->last_name,
                    'verification_status' => 'unverified',
                ]
            );

            // Store the file under a private path
            $path = $photo->store('id-proofs/' . $user->id, ['disk' => 'local']);

            // Discard any previous pending attachment file for this user (file only)
            Attachment::where('attachable_type', User::class)
                ->where('attachable_id', $user->id)
                ->where('file_discarded', false)
                ->where('metadata->purpose', 'id_proof')
                ->each(function ($att) {
                    if ($att->disk && $att->path && Storage::disk($att->disk)->exists($att->path)) {
                        Storage::disk($att->disk)->delete($att->path);
                    }
                    $att->update(['file_discarded' => true]);
                });

            $att = Attachment::create([
                'attachable_type' => User::class,
                'attachable_id'   => $user->id,
                'disk'            => 'local',
                'path'            => $path,
                'original_name'   => $photo->getClientOriginalName(),
                'mime_type'       => $photo->getMimeType(),
                'size_bytes'      => $photo->getSize(),
                'sha256'          => hash_file('sha256', $photo->getRealPath()),
                'uploaded_by'     => $user->id,
                'metadata'        => ['purpose' => 'id_proof', 'national_id' => $nid],
            ]);

            // Update user
            $user->forceFill([
                'national_id'                  => $nid,
                'national_id_status'           => 'pending',
                'national_id_verified_at'      => null,
                'national_id_rejection_reason' => null,
            ])->save();

            // Bridge to canonical employee record
            $profile = EmployeeProfile::firstOrCreate(
                ['employee_id' => $employee->id, 'user_id' => $user->id],
                ['claimed_at' => now(), 'claim_status' => 'pending', 'claim_ip' => request()?->ip()]
            );
            if ($profile->claim_status !== 'pending') {
                $profile->update(['claim_status' => 'pending']);
            }

            $this->audit->record('identity.claim_submit', $user, $user, null, [
                'national_id' => $nid, 'attachment_id' => $att->id,
            ]);

            return $profile;
        });
    }

    public function approve(EmployeeProfile $profile, User $reviewer): void
    {
        DB::transaction(function () use ($profile, $reviewer) {
            $user     = $profile->user;
            $employee = $profile->employee;

            $user->forceFill([
                'national_id_status'      => 'verified',
                'national_id_verified_at' => now(),
                'national_id_rejection_reason' => null,
            ])->save();

            $profile->update(['claim_status' => 'verified']);
            $employee->update(['verification_status' => 'verified', 'verified_at' => now()]);

            $this->shredPhoto($user);

            $this->audit->record('identity.claim_approve', $reviewer, $profile, null, [
                'user_id' => $user->id, 'national_id' => $user->national_id,
            ]);
        });
    }

    public function reject(EmployeeProfile $profile, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($profile, $reviewer, $reason) {
            $user = $profile->user;

            $user->forceFill([
                'national_id_status'           => 'rejected',
                'national_id_rejection_reason' => $reason,
            ])->save();

            $profile->update(['claim_status' => 'rejected']);
            $this->shredPhoto($user);

            $this->audit->record('identity.claim_reject', $reviewer, $profile, null, [
                'user_id' => $user->id, 'reason' => $reason,
            ]);
        });
    }

    /** Delete the on-disk ID photo files but keep the attachment row metadata. */
    private function shredPhoto(User $user): void
    {
        Attachment::where('attachable_type', User::class)
            ->where('attachable_id', $user->id)
            ->where('file_discarded', false)
            ->where('metadata->purpose', 'id_proof')
            ->each(function ($att) {
                if ($att->disk && $att->path && Storage::disk($att->disk)->exists($att->path)) {
                    Storage::disk($att->disk)->delete($att->path);
                }
                $att->update(['file_discarded' => true, 'path' => '__discarded__']);
            });
    }
}
