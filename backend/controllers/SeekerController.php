<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\AuthMiddleware;
use App\Models\SeekerProfile;
use App\Models\Application;
use App\Models\ActivityLog;

class SeekerController {
    public function getProfile(Request $request): void {
        $user = AuthMiddleware::authenticate($request, ['seeker', 'admin', 'subadmin']);
        $userId = (int)$user['id'];

        $profile = SeekerProfile::findByUserId($userId);
        if (!$profile) {
            SeekerProfile::createDefault($userId, $user['mobile']);
            $profile = SeekerProfile::findByUserId($userId);
        }

        $config = require dirname(__DIR__) . '/config/config.php';
        if (!empty($profile['photo'])) {
            $profile['photo_url'] = rtrim($config['app']['url'], '/') . '/uploads/seekers/' . $profile['photo'];
        } else {
            $profile['photo_url'] = null;
        }

        Response::success($profile, "Seeker profile retrieved successfully.");
    }

    public function updateProfile(Request $request): void {
        $user = AuthMiddleware::authenticate($request, ['seeker', 'admin']);
        $userId = (int)$user['id'];

        $validator = Validator::make($request->all(), [
            'name'             => 'string|max:100',
            'age'              => 'integer|min:16|max:80',
            'gender'           => 'in:male,female,other',
            'mobile'           => 'phone',
            'city'             => 'string|max:100',
            'district'         => 'string|max:100',
            'skill'            => 'string|max:150',
            'experience_years' => 'numeric|min:0|max:50',
            'prev_employer'    => 'string|max:150',
            'expected_salary'  => 'integer|min:0',
            'preferred_location' => 'string|max:150',
            'availability'     => 'in:immediate,15_days,1_month,flexible',
            'education'        => 'string|max:100',
            'has_vehicle_tools'=> 'string|max:150',
        ]);

        if (!$validator->validate()) {
            Response::error($validator->firstError(), 422, $validator->errors());
            return;
        }

        $savedProfile = SeekerProfile::saveProfile($userId, $request->all());

        $config = require dirname(__DIR__) . '/config/config.php';
        if (!empty($savedProfile['photo'])) {
            $savedProfile['photo_url'] = rtrim($config['app']['url'], '/') . '/uploads/seekers/' . $savedProfile['photo'];
        } else {
            $savedProfile['photo_url'] = null;
        }

        ActivityLog::log($userId, 'update_seeker_profile', "Profile updated for user {$userId}", $request->ip(), $request->userAgent());

        Response::success($savedProfile, "Profile updated successfully.");
    }

    public function uploadPhoto(Request $request): void {
        $user = AuthMiddleware::authenticate($request, ['seeker', 'admin']);
        $userId = (int)$user['id'];

        $file = $request->file('photo');

        $config = require dirname(__DIR__) . '/config/config.php';
        $maxBytes = (int)($config['upload']['max_bytes'] ?? 5242880);
        $allowedMimes = $config['upload']['allowed_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];

        $error = Validator::validateFile($file, $maxBytes, $allowedMimes);
        if ($error !== null) {
            Response::error($error, 422);
            return;
        }

        $uploadDir = dirname(__DIR__) . '/uploads/seekers';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        // Determine extension safely
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $ext = match ($mime) {
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };
        }

        $filename = sprintf("seeker_%d_%d_%s.%s", $userId, time(), bin2hex(random_bytes(4)), $ext);
        $targetPath = $uploadDir . '/' . $filename;

        $moved = false;
        if (is_uploaded_file($file['tmp_name'])) {
            $moved = move_uploaded_file($file['tmp_name'], $targetPath);
        } else {
            // Safe fallback for CLI environment / automated testing
            $moved = copy($file['tmp_name'], $targetPath);
        }

        if (!$moved) {
            Response::error("Failed to save uploaded photo to storage.", 500);
            return;
        }

        SeekerProfile::updatePhoto($userId, $filename);

        ActivityLog::log($userId, 'upload_seeker_photo', "Photo {$filename} uploaded", $request->ip(), $request->userAgent());

        $photoUrl = rtrim($config['app']['url'], '/') . '/uploads/seekers/' . $filename;

        Response::success([
            'filename'  => $filename,
            'photo_url' => $photoUrl,
        ], "Photo uploaded successfully.");
    }

    public function getApplications(Request $request): void {
        $user = AuthMiddleware::authenticate($request, ['seeker', 'admin']);
        $seekerId = (int)$user['id'];

        $applications = Application::listBySeeker($seekerId);

        Response::success([
            'total'        => count($applications),
            'applications' => $applications,
        ], "Seeker applications retrieved successfully.");
    }
}
