<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\AuthMiddleware;
use App\Models\Job;
use App\Models\Application;
use App\Models\ActivityLog;

class JobController {
    public function index(Request $request): void {
        $page = (int)$request->get('page', 1);
        $perPage = (int)$request->get('per_page', 10);

        $filters = [
            'skill'       => $request->get('skill'),
            'category_id' => $request->get('category_id'),
            'city'        => $request->get('city'),
            'district'    => $request->get('district'),
            'salary'      => $request->get('salary'),
            'salary_min'  => $request->get('salary_min'),
            'shift'       => $request->get('shift'),
        ];

        $result = Job::listFiltered($filters, $page, $perPage);

        Response::success($result, "Jobs retrieved successfully.");
    }

    public function show(Request $request, string $id): void {
        $jobId = (int)$id;
        if ($jobId <= 0) {
            Response::error("Invalid job ID.", 400);
            return;
        }

        $job = Job::findById($jobId);
        if (!$job) {
            Response::error("Job not found.", 404);
            return;
        }

        Response::success($job, "Job details retrieved successfully.");
    }

    public function apply(Request $request, string $id): void {
        $user = AuthMiddleware::authenticate($request, ['seeker']);
        $seekerId = (int)$user['id'];
        $jobId = (int)$id;

        if ($jobId <= 0) {
            Response::error("Invalid job ID.", 400);
            return;
        }

        $job = Job::findById($jobId);
        if (!$job) {
            Response::error("Job not found.", 404);
            return;
        }

        if ($job['status'] !== 'active') {
            Response::error("This job is currently not accepting applications ({$job['status']}).", 400);
            return;
        }

        if (Application::hasApplied($jobId, $seekerId)) {
            Response::error("You have already applied for this job.", 409);
            return;
        }

        $applicationId = Application::apply($jobId, $seekerId);

        ActivityLog::log($seekerId, 'apply_job', "Seeker {$seekerId} applied to job {$jobId} ({$job['title']})", $request->ip(), $request->userAgent());

        Response::success([
            'application_id' => $applicationId,
            'job_id'         => $jobId,
            'job_title'      => $job['title'],
            'company_name'   => $job['company_name'] ?? 'N/A',
            'status'         => 'applied',
            'applied_at'     => date('Y-m-d H:i:s'),
        ], "Application submitted successfully.", 201);
    }
}
