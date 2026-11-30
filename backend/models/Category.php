<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Category {
    public static function listActive(): array {
        $sql = "SELECT id, name, slug, icon, status, created_at 
                FROM categories 
                WHERE status = 'active' 
                ORDER BY name ASC";

        return Database::fetchAll($sql);
    }

    public static function findById(int $id): ?array {
        $sql = "SELECT * FROM categories WHERE id = :id LIMIT 1";
        return Database::fetchOne($sql, [':id' => $id]);
    }
}
