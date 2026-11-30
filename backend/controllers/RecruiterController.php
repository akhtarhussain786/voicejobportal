<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\AuthMiddleware;
use App\Models\Job;
use App\Models\Application;
use App\Models\Category;
use App\Models\RecruiterProfile;
use App\Models\Setting;
use App\Models\ActivityLog;

/**
 * Recruiter REST API — powers the recruiter experience in the mobile app.
 * All job/applicant operations are strictly scoped to the authenticated
 * recruiter (multi-tenancy) and gated behind an "approved" account.
 */
class RecruiterController {
    /**
     * Authenticate as a recruiter and ensure the account is approved & active.
     * On success returns [user, profile]; on a gate failure it emits the error
     * response and returns null so the caller can simply `return`.
     * (AuthMiddleware::authenticate throws for missing token / wrong role.)
     */
    private function requireApprovedRecruiter(Request $request): ?array {
        $user = AuthMiddleware::authenticate($request, ['recruiter']);
        $profile = RecruiterProfile::findByUserId((int)$user['id']);

        if (!$profile) {
            Response::error("Recruiter profile not found.", 404);
            return null;
        }

        if (($profile['approval_status'] ?? 'pending') !== 'approved') {
            Response::error(
                "Your recruiter account is pending verification by the admin team. You will be able to post jobs once approved.",
                403,
                ['approval_status' => $profile['approval_status'] ?? 'pending']
            );
            return null;
        }

        return [$user, $profile];
    }

    public function getProfile(Request $request): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [, $profile] = $ctx;
        unset($profile['id_proof']); // never expose the raw ID document path to the app
        Response::success($profile, "Recruiter profile retrieved successfully.");
    }

    public function dashboard(Request $request): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $recruiterId = (int)$user['id'];

        Response::success([
            'jobs'             => Job::getStatsByRecruiter($recruiterId),
            'pipeline'         => Application::getPipelineStats($recruiterId),
            'applicants_by_job'=> Application::getApplicantsPerJob($recruiterId),
        ], "Recruiter dashboard retrieved successfully.");
    }

    public function listJobs(Request $request): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $status = $request->get('status');
        $jobs = Job::listByRecruiter((int)$user['id'], is_string($status) ? $status : null);

        Response::success([
            'total' => count($jobs),
            'items' => $jobs,
        ], "Recruiter jobs retrieved successfully.");
    }

    public function createJob(Request $request): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $recruiterId = (int)$user['id'];

        $validator = Validator::make($request->all(), [
            'title'               => 'required|string|min:3|max:150',
            'category_id'         => 'required|integer|min:1',
            'description'         => 'required|string|min:10|max:5000',
            'vacancies'           => 'integer|min:1|max:9999',
            'salary_min'          => 'integer|min:0',
            'salary_max'          => 'integer|min:0',
            'city'                => 'required|string|max:100',
            'district'            => 'string|max:100',
            'experience_required' => 'numeric|min:0|max:50',
            'shift'               => 'in:day,night,rotational,flexible',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        if (!Category::findById((int)$request->input('category_id'))) {
            Response::error("Selected job category does not exist.", 422);
            return;
        }

        $salaryMin = (int)$request->input('salary_min', 0);
        $salaryMax = (int)$request->input('salary_max', 0);
        if ($salaryMax > 0 && $salaryMax < $salaryMin) {
            Response::error("Maximum salary cannot be less than the minimum salary.", 422);
            return;
        }

        // Admin policy: new jobs may require admin approval before going live.
        $status = Setting::isJobApprovalRequired() ? 'pending' : 'active';

        $jobId = Job::create([
            'recruiter_id'        => $recruiterId,
            'title'               => trim((string)$request->input('title')),
            'category_id'         => (int)$request->input('category_id'),
            'description'         => trim((string)$request->input('description')),
            'vacancies'           => (int)$request->input('vacancies', 1),
            'salary_min'          => $salaryMin,
            'salary_max'          => $salaryMax,
            'city'                => trim((string)$request->input('city')),
            'district'            => $request->input('district'),
            'experience_required' => (float)$request->input('experience_required', 0),
            'shift'               => (string)$request->input('shift', 'day'),
            'last_date'           => $request->input('last_date'),
            'status'              => $status,
        ]);

        ActivityLog::log($recruiterId, 'recruiter_create_job', "Recruiter {$recruiterId} created job {$jobId}", $request->ip(), $request->userAgent());

        Response::success([
            'job_id' => $jobId,
            'status' => $status,
        ], $status === 'pending'
            ? "Job submitted and is awaiting admin approval."
            : "Job posted successfully and is now live.", 201);
    }

    public function updateJob(Request $request, string $id): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $recruiterId = (int)$user['id'];
        $jobId = (int)$id;

        $existing = Job::findByIdAndRecruiter($jobId, $recruiterId);
        if (!$existing) {
            Response::error("Job not found or you do not have permission to edit it.", 404);
            return;
        }

        $validator = Validator::make($request->all(), [
            'title'               => 'string|min:3|max:150',
            'category_id'         => 'integer|min:1',
            'description'         => 'string|min:10|max:5000',
            'vacancies'           => 'integer|min:1|max:9999',
            'salary_min'          => 'integer|min:0',
            'salary_max'          => 'integer|min:0',
            'city'                => 'string|max:100',
            'district'            => 'string|max:100',
            'experience_required' => 'numeric|min:0|max:50',
            'shift'               => 'in:day,night,rotational,flexible',
            'status'              => 'in:active,paused,closed',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $fields = ['title', 'category_id', 'description', 'vacancies', 'salary_min', 'salary_max', 'city', 'district', 'experience_required', 'shift', 'last_date', 'status'];
        $data = [];
        foreach ($fields as $f) {
            $val = $request->input($f);
            if ($val !== null) {
                $data[$f] = $val;
            }
        }

        $ok = Job::updateByRecruiter($jobId, $recruiterId, $data);
        ActivityLog::log($recruiterId, 'recruiter_update_job', "Recruiter {$recruiterId} updated job {$jobId}", $request->ip(), $request->userAgent());

        Response::success(
            ['job' => Job::findByIdAndRecruiter($jobId, $recruiterId)],
            $ok ? "Job updated successfully." : "No changes were applied."
        );
    }

    public function updateJobStatus(Request $request, string $id): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $recruiterId = (int)$user['id'];
        $jobId = (int)$id;

        $status = (string)$request->input('status', '');
        if (!in_array($status, ['active', 'paused', 'closed'], true)) {
            Response::error("Invalid status. Allowed values: active, paused, closed.", 422);
            return;
        }

        $ok = Job::updateStatusByRecruiter($jobId, $recruiterId, $status);
        if (!$ok) {
            Response::error("Job not found or no permission to update it.", 404);
            return;
        }

        ActivityLog::log($recruiterId, 'recruiter_job_status', "Recruiter {$recruiterId} set job {$jobId} to {$status}", $request->ip(), $request->userAgent());
        Response::success(['job_id' => $jobId, 'status' => $status], "Job status updated to {$status}.");
    }

    public function deleteJob(Request $request, string $id): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $recruiterId = (int)$user['id'];
        $jobId = (int)$id;

        $ok = Job::deleteByRecruiter($jobId, $recruiterId);
        if (!$ok) {
            Response::error("Job not found or no permission to delete it.", 404);
            return;
        }

        ActivityLog::log($recruiterId, 'recruiter_delete_job', "Recruiter {$recruiterId} deleted job {$jobId}", $request->ip(), $request->userAgent());
        Response::success(['job_id' => $jobId], "Job deleted successfully.");
    }

    public function listApplicants(Request $request): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;

        $applicants = Application::listByRecruiter((int)$user['id'], [
            'job_id'  => $request->get('job_id'),
            'status'  => $request->get('status'),
            'city'    => $request->get('city'),
            'min_exp' => $request->get('min_exp'),
        ]);

        Response::success([
            'total' => count($applicants),
            'items' => $applicants,
        ], "Applicants retrieved successfully.");
    }

    public function updateApplicationStatus(Request $request, string $id): void {
        $ctx = $this->requireApprovedRecruiter($request);
        if ($ctx === null) return;
        [$user] = $ctx;
        $recruiterId = (int)$user['id'];
        $applicationId = (int)$id;

        $status = (string)$request->input('status', '');
        if (!in_array($status, ['applied', 'shortlisted', 'rejected', 'hired'], true)) {
            Response::error("Invalid status. Allowed values: applied, shortlisted, rejected, hired.", 422);
            return;
        }

        $ok = Application::updateStatusByRecruiter($applicationId, $recruiterId, $status);
        if (!$ok) {
            Response::error("Application not found or you do not have permission to update it.", 404);
            return;
        }

        ActivityLog::log($recruiterId, 'recruiter_update_application', "Recruiter {$recruiterId} set application {$applicationId} to {$status}", $request->ip(), $request->userAgent());
        Response::success(['application_id' => $applicationId, 'status' => $status], "Applicant status updated to {$status}.");
    }
}
