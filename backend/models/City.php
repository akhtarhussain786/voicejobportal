<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class City {
    public static function listActive(): array {
        $sql = "SELECT id, name, district, state, status, created_at 
                FROM cities 
                WHERE status = 'active' 
                ORDER BY name ASC";

        return Database::fetchAll($sql);
    }
}
