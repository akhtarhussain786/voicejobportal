<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\City;

class MetaController {
    public function categories(Request $request): void {
        $categories = Category::listActive();

        Response::success([
            'total'      => count($categories),
            'categories' => $categories,
        ], "Job categories retrieved successfully.");
    }

    public function cities(Request $request): void {
        $cities = City::listActive();

        Response::success([
            'total'  => count($cities),
            'state'  => 'Bihar',
            'cities' => $cities,
        ], "Cities retrieved successfully.");
    }
}
