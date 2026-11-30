<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Application {
    public static function hasApplied(int $jobId, int $seekerId): bool {
        $sql = "SELECT id FROM applications WHERE job_id = :job_id AND seeker_id = :seeker_id LIMIT 1";
        return (bool)Database::fetchColumn($sql, [
            ':job_id'    => $jobId,
            ':seeker_id' => $seekerId,
        ]);
    }

    public static function apply(int $jobId, int $seekerId): int {
        return (int)Database::insert('applications', [
            'job_id'    => $jobId,
            'seeker_id' => $seekerId,
            'status'    => 'applied',
        ]);
    }

    public static function listBySeeker(int $seekerId): array {
        $sql = "SELECT a.id AS application_id, 
                       a.status AS application_status, 
                       a.applied_at, 
                       j.id AS job_id, 
                       j.title AS job_title, 
                       j.city AS job_city, 
                       j.district AS job_district, 
                       j.salary_min, 
                       j.salary_max, 
                       j.shift, 
                       c.name AS category_name, 
                       rp.company AS company_name
                FROM applications a
                INNER JOIN jobs j ON j.id = a.job_id
                INNER JOIN categories c ON c.id = j.category_id
                LEFT JOIN recruiter_profiles rp ON rp.user_id = j.recruiter_id
                WHERE a.seeker_id = :seeker_id
                ORDER BY a.applied_at DESC";

        return Database::fetchAll($sql, [':seeker_id' => $seekerId]);
    }

    public static function listByRecruiter(int $recruiterId, array $filters = []): array {
        $conditions = ["j.recruiter_id = :recruiter_id"];
        $params = [':recruiter_id' => $recruiterId];

        if (!empty($filters['job_id'])) {
            $conditions[] = "a.job_id = :job_id";
            $params[':job_id'] = (int)$filters['job_id'];
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['applied', 'shortlisted', 'rejected', 'hired'], true)) {
            $conditions[] = "a.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['city'])) {
            $conditions[] = "(sp.city LIKE :city OR sp.district LIKE :city_dist)";
            $params[':city'] = '%' . $filters['city'] . '%';
            $params[':city_dist'] = '%' . $filters['city'] . '%';
        }

        if (isset($filters['min_exp']) && $filters['min_exp'] !== '') {
            $conditions[] = "sp.experience_years >= :min_exp";
            $params[':min_exp'] = (float)$filters['min_exp'];
        }

        $whereClause = implode(' AND ', $conditions);

        $sql = "SELECT a.id AS application_id,
                       a.status AS application_status,
                       a.applied_at,
                       a.updated_at AS status_updated_at,
                       j.id AS job_id,
                       j.title AS job_title,
                       j.city AS job_city,
                       u.id AS seeker_id,
                       u.mobile AS seeker_user_mobile,
                       sp.name AS seeker_name,
                       sp.mobile AS seeker_profile_mobile,
                       sp.age,
                       sp.gender,
                       sp.city AS seeker_city,
                       sp.district AS seeker_district,
                       sp.skill AS seeker_skill,
                       sp.experience_years,
                       sp.prev_employer,
                       sp.expected_salary,
                       sp.preferred_location,
                       sp.availability,
                       sp.education,
                       sp.has_vehicle_tools,
                       sp.photo
                FROM applications a
                INNER JOIN jobs j ON j.id = a.job_id
                INNER JOIN users u ON u.id = a.seeker_id
                LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
                WHERE {$whereClause}
                ORDER BY a.applied_at DESC";

        return Database::fetchAll($sql, $params);
    }

    public static function updateStatusByRecruiter(int $applicationId, int $recruiterId, string $status): bool {
        if (!in_array($status, ['applied', 'shortlisted', 'rejected', 'hired'], true)) {
            return false;
        }

        // Verify application belongs to a job owned by this recruiter
        $sql = "SELECT a.id, a.seeker_id, j.title, j.id AS job_id
                FROM applications a
                INNER JOIN jobs j ON j.id = a.job_id
                WHERE a.id = :app_id AND j.recruiter_id = :rid
                LIMIT 1";
        $app = Database::fetchOne($sql, [':app_id' => $applicationId, ':rid' => $recruiterId]);
        if (!$app) {
            return false;
        }

        $updated = Database::update('applications', ['status' => $status], 'id = :id', [':id' => $applicationId]);

        // Insert seeker notification if updated
        if ($updated > 0) {
            $statusLabels = [
                'shortlisted' => 'Congratulations! You have been shortlisted for',
                'hired'       => 'Great news! You have been marked as hired for',
                'rejected'    => 'Update on your job application for',
                'applied'     => 'Status updated to applied for',
            ];
            $prefix = $statusLabels[$status] ?? 'Update on';
            Database::insert('notifications', [
                'user_id' => $app['seeker_id'],
                'title'   => "Application " . ucfirst($status),
                'message' => "{$prefix} '{$app['title']}'.",
            ]);
        }

        return $updated > 0;
    }

    public static function getPipelineStats(int $recruiterId): array {
        $sql = "SELECT 
                    COUNT(a.id) as total_applicants,
                    SUM(CASE WHEN a.status = 'applied' THEN 1 ELSE 0 END) as applied_count,
                    SUM(CASE WHEN a.status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted_count,
                    SUM(CASE WHEN a.status = 'hired' THEN 1 ELSE 0 END) as hired_count,
                    SUM(CASE WHEN a.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
                FROM applications a
                INNER JOIN jobs j ON j.id = a.job_id
                WHERE j.recruiter_id = :rid";
        $row = Database::fetchOne($sql, [':rid' => $recruiterId]);
        return $row ?: [
            'total_applicants'  => 0,
            'applied_count'     => 0,
            'shortlisted_count' => 0,
            'hired_count'       => 0,
            'rejected_count'    => 0,
        ];
    }

    public static function getApplicantsPerJob(int $recruiterId): array {
        $sql = "SELECT j.id, j.title, j.vacancies, j.status,
                       COUNT(a.id) as applicants_count
                FROM jobs j
                LEFT JOIN applications a ON a.job_id = j.id
                WHERE j.recruiter_id = :rid
                GROUP BY j.id, j.title, j.vacancies, j.status
                ORDER BY applicants_count DESC, j.created_at DESC
                LIMIT 10";
        return Database::fetchAll($sql, [':rid' => $recruiterId]);
    }
}
