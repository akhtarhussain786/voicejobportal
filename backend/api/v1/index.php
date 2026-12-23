<?php
declare(strict_types=1);

/**
 * Voice-First Job Portal - REST API v1 Front Controller
 * Plain MVC Architecture - Compatible with cPanel Shared Hosting & PHP 8.x
 */

// Load Composer Autoloader
$autoloader = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!file_exists($autoloader)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Composer dependencies not installed. Please run "composer install" in backend directory.',
        'data'    => null,
    ]);
    exit;
}
require_once $autoloader;

// Load Application Configuration
$config = require dirname(__DIR__, 2) . '/config/config.php';

// Initialize Central Error and Exception Handler
\App\Core\ErrorHandler::register((bool)($config['app']['debug'] ?? true));

// Create Router and Request
$basePath = (string)($config['app']['base_path'] ?? '/backend/api/v1');
$router = new \App\Core\Router($basePath);
$request = new \App\Core\Request();

// -----------------------------------------------------------------------------
// Route Definitions
// -----------------------------------------------------------------------------

// 1. Authentication Routes (OTP + Password based)
$router->post('/auth/send-otp', [\App\Controllers\AuthController::class, 'sendOtp']);
$router->post('/auth/verify-otp', [\App\Controllers\AuthController::class, 'verifyOtp']);
$router->post('/auth/login', [\App\Controllers\AuthController::class, 'login']);
$router->post('/auth/register', [\App\Controllers\AuthController::class, 'register']);
$router->post('/auth/forgot-password', [\App\Controllers\AuthController::class, 'forgotPassword']);
$router->post('/auth/reset-password', [\App\Controllers\AuthController::class, 'resetPassword']);

// 2. Seeker Profile Routes (Requires JWT Bearer Token)
$router->get('/seeker/profile', [\App\Controllers\SeekerController::class, 'getProfile']);
$router->put('/seeker/profile', [\App\Controllers\SeekerController::class, 'updateProfile']);
$router->post('/seeker/profile', [\App\Controllers\SeekerController::class, 'updateProfile']); // Form-data support
$router->post('/seeker/photo', [\App\Controllers\SeekerController::class, 'uploadPhoto']);
$router->get('/seeker/applications', [\App\Controllers\SeekerController::class, 'getApplications']);

// 3. Jobs Routes (Public browsing / Seeker apply)
$router->get('/jobs', [\App\Controllers\JobController::class, 'index']);
$router->get('/jobs/{id}', [\App\Controllers\JobController::class, 'show']);
$router->post('/jobs/{id}/apply', [\App\Controllers\JobController::class, 'apply']);

// 3b. Recruiter Routes (Requires JWT Bearer Token, approved recruiter)
$router->get('/recruiter/profile', [\App\Controllers\RecruiterController::class, 'getProfile']);
$router->get('/recruiter/dashboard', [\App\Controllers\RecruiterController::class, 'dashboard']);
$router->get('/recruiter/jobs', [\App\Controllers\RecruiterController::class, 'listJobs']);
$router->post('/recruiter/jobs', [\App\Controllers\RecruiterController::class, 'createJob']);
$router->put('/recruiter/jobs/{id}', [\App\Controllers\RecruiterController::class, 'updateJob']);
$router->post('/recruiter/jobs/{id}/status', [\App\Controllers\RecruiterController::class, 'updateJobStatus']);
$router->delete('/recruiter/jobs/{id}', [\App\Controllers\RecruiterController::class, 'deleteJob']);
$router->get('/recruiter/applicants', [\App\Controllers\RecruiterController::class, 'listApplicants']);
$router->post('/recruiter/applications/{id}/status', [\App\Controllers\RecruiterController::class, 'updateApplicationStatus']);

// 4. Metadata Routes (Public)
$router->get('/categories', [\App\Controllers\MetaController::class, 'categories']);
$router->get('/cities', [\App\Controllers\MetaController::class, 'cities']);

// 5. Device Token Routes (FCM)
$router->post('/device/fcm-token', [\App\Controllers\DeviceController::class, 'saveFcmToken']);

// 6. Base / Health Check Route
$router->get('/', function (\App\Core\Request $req) use ($config) {
    \App\Core\Response::success([
        'api_name'    => $config['app']['name'] ?? 'Voice Job Portal API',
        'version'     => '1.0.0',
        'status'      => 'online',
        'environment' => $config['app']['env'] ?? 'production',
        'endpoints'   => [
            'POST /auth/send-otp',
            'POST /auth/verify-otp',
            'GET  /seeker/profile',
            'PUT  /seeker/profile',
            'POST /seeker/photo',
            'GET  /seeker/applications',
            'GET  /jobs',
            'GET  /jobs/{id}',
            'POST /jobs/{id}/apply',
            'GET  /categories',
            'GET  /cities',
            'POST /device/fcm-token',
        ],
    ], "Welcome to Voice-First Job Portal API v1");
});

// Dispatch the incoming request
$router->dispatch($request);
