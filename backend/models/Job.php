<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Job {
    public static function findById(int $id): ?array {
        $sql = "SELECT j.*, 
                       c.name AS category_name, 
                       c.slug AS category_slug, 
                       c.icon AS category_icon,
                       rp.company AS company_name, 
                       rp.contact_person, 
                       rp.mobile AS recruiter_mobile
                FROM jobs j
                INNER JOIN categories c ON c.id = j.category_id
                LEFT JOIN recruiter_profiles rp ON rp.user_id = j.recruiter_id
                WHERE j.id = :id
                LIMIT 1";

        return Database::fetchOne($sql, [':id' => $id]);
    }

    public static function listFiltered(array $filters = [], int $page = 1, int $perPage = 10): array {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = ["j.status = 'active'"];
        $params = [];

        // Filter by skill or category
        if (!empty($filters['skill'])) {
            $conditions[] = "(c.slug LIKE :skill_slug OR c.name LIKE :skill_name OR j.title LIKE :skill_title)";
            $params[':skill_slug'] = '%' . $filters['skill'] . '%';
            $params[':skill_name'] = '%' . $filters['skill'] . '%';
            $params[':skill_title'] = '%' . $filters['skill'] . '%';
        }

        // Filter by category_id directly if provided
        if (!empty($filters['category_id'])) {
            $conditions[] = "j.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        // Filter by city
        if (!empty($filters['city'])) {
            $conditions[] = "j.city LIKE :city";
            $params[':city'] = '%' . $filters['city'] . '%';
        }

        // Filter by district
        if (!empty($filters['district'])) {
            $conditions[] = "j.district LIKE :district";
            $params[':district'] = '%' . $filters['district'] . '%';
        }

        // Filter by salary (minimum salary threshold)
        if (!empty($filters['salary'])) {
            $conditions[] = "j.salary_max >= :salary";
            $params[':salary'] = (int)$filters['salary'];
        } elseif (!empty($filters['salary_min'])) {
            $conditions[] = "j.salary_max >= :salary_min";
            $params[':salary_min'] = (int)$filters['salary_min'];
        }

        // Filter by shift
        if (!empty($filters['shift'])) {
            $conditions[] = "j.shift = :shift";
            $params[':shift'] = $filters['shift'];
        }

        $whereClause = implode(' AND ', $conditions);

        // Count total rows matching criteria
        $countSql = "SELECT COUNT(*) FROM jobs j INNER JOIN categories c ON c.id = j.category_id WHERE {$whereClause}";
        $total = (int)Database::fetchColumn($countSql, $params);

        // Fetch paginated records
        // Note: in PDO with MySQL emulate prepares = false, LIMIT and OFFSET need to be integers or interpolated safely
        $dataSql = "SELECT j.*, 
                           c.name AS category_name, 
                           c.slug AS category_slug, 
                           c.icon AS category_icon,
                           rp.company AS company_name
                    FROM jobs j
                    INNER JOIN categories c ON c.id = j.category_id
                    LEFT JOIN recruiter_profiles rp ON rp.user_id = j.recruiter_id
                    WHERE {$whereClause}
                    ORDER BY j.featured DESC, j.created_at DESC
                    LIMIT {$perPage} OFFSET {$offset}";

        $jobs = Database::fetchAll($dataSql, $params);

        return [
            'items'       => $jobs,
            'pagination'  => [
                'total'        => $total,
                'page'         => $page,
                'per_page'     => $perPage,
                'total_pages'  => (int)ceil($total / $perPage),
            ],
        ];
    }

    public static function create(array $data): int {
        return (int)Database::insert('jobs', [
            'recruiter_id'        => $data['recruiter_id'],
            'title'               => $data['title'],
            'category_id'         => (int)$data['category_id'],
            'description'         => $data['description'],
            'vacancies'           => max(1, (int)($data['vacancies'] ?? 1)),
            'salary_min'          => max(0, (int)($data['salary_min'] ?? 0)),
            'salary_max'          => max(0, (int)($data['salary_max'] ?? 0)),
            'city'                => $data['city'],
            'district'            => $data['district'] ?? null,
            'experience_required' => (float)($data['experience_required'] ?? 0.0),
            'shift'               => $data['shift'] ?? 'day',
            'last_date'           => !empty($data['last_date']) ? $data['last_date'] : null,
            'status'              => $data['status'] ?? 'active',
            'featured'            => !empty($data['featured']) ? 1 : 0,
        ]);
    }

    public static function findByIdAndRecruiter(int $id, int $recruiterId): ?array {
        $sql = "SELECT j.*, c.name AS category_name, c.slug AS category_slug,
                       (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicants_count
                FROM jobs j
                INNER JOIN categories c ON c.id = j.category_id
                WHERE j.id = :id AND j.recruiter_id = :recruiter_id
                LIMIT 1";
        return Database::fetchOne($sql, [':id' => $id, ':recruiter_id' => $recruiterId]);
    }

    public static function listByRecruiter(int $recruiterId, ?string $status = null): array {
        $params = [':recruiter_id' => $recruiterId];
        $statusSql = '';
        if ($status !== null && $status !== '') {
            $statusSql = "AND j.status = :status";
            $params[':status'] = $status;
        }

        $sql = "SELECT j.*, c.name AS category_name,
                       (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicants_count
                FROM jobs j
                INNER JOIN categories c ON c.id = j.category_id
                WHERE j.recruiter_id = :recruiter_id {$statusSql}
                ORDER BY j.created_at DESC";

        return Database::fetchAll($sql, $params);
    }

    public static function updateByRecruiter(int $id, int $recruiterId, array $data): bool {
        $allowed = ['title', 'category_id', 'description', 'vacancies', 'salary_min', 'salary_max', 'city', 'district', 'experience_required', 'shift', 'last_date', 'status'];
        $update = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $update[$f] = $data[$f];
            }
        }
        if (empty($update)) {
            return false;
        }
        $res = Database::update('jobs', $update, 'id = :id AND recruiter_id = :recruiter_id', [':id' => $id, ':recruiter_id' => $recruiterId]);
        return $res > 0;
    }

    public static function deleteByRecruiter(int $id, int $recruiterId): bool {
        $stmt = Database::run("DELETE FROM jobs WHERE id = :id AND recruiter_id = :recruiter_id", [':id' => $id, ':recruiter_id' => $recruiterId]);
        return $stmt->rowCount() > 0;
    }

    public static function updateStatusByRecruiter(int $id, int $recruiterId, string $status): bool {
        if (!in_array($status, ['active', 'paused', 'closed'], true)) {
            return false;
        }
        $res = Database::update('jobs', ['status' => $status], 'id = :id AND recruiter_id = :recruiter_id', [':id' => $id, ':recruiter_id' => $recruiterId]);
        return $res > 0;
    }

    public static function getStatsByRecruiter(int $recruiterId): array {
        $sql = "SELECT 
                    COUNT(*) as total_jobs,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_jobs,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_jobs,
                    SUM(CASE WHEN status = 'paused' THEN 1 ELSE 0 END) as paused_jobs,
                    SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_jobs,
                    COALESCE(SUM(vacancies), 0) as total_vacancies,
                    COALESCE(SUM(CASE WHEN status = 'active' THEN vacancies ELSE 0 END), 0) as active_vacancies
                FROM jobs 
                WHERE recruiter_id = :rid";
        $row = Database::fetchOne($sql, [':rid' => $recruiterId]);
        return $row ?: [
            'total_jobs' => 0,
            'active_jobs' => 0,
            'pending_jobs' => 0,
            'paused_jobs' => 0,
            'closed_jobs' => 0,
            'total_vacancies' => 0,
            'active_vacancies' => 0,
        ];
    }
}
