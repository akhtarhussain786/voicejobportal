-- Voice-First Job Portal - Stage 1 Seed Data
-- 1 Admin, 15 Categories, 20 Bihar Cities, Sample Recruiter, 10 Realistic Jobs

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Seed Users (1 Admin, 1 Recruiter, 1 Seeker, 1 Sub-Admin)
INSERT INTO `users` (`id`, `mobile`, `email`, `name`, `password`, `role`, `status`, `created_at`) VALUES
(1, '9999999999', 'admin@voicejobportal.in', 'System Administrator', '$2y$10$07khwyXDdr0KREpg3LnShetHEmhMDRf0qEzyQJrCmSuWoLFLMe/XS', 'admin', 'active', NOW()),
(2, '9876543210', 'ramesh@biharlogistics.in', 'Ramesh Sharma', '$2y$10$SZ3lMHwjJSvUjDGPLAHP2.0bwd.hJXk7KF7NT.INaNXW83szQvaNK', 'recruiter', 'active', NOW()),
(3, '9123456780', 'amit.kumar@example.com', 'Amit Kumar', NULL, 'seeker', 'active', NOW()),
(4, '9888888888', 'subadmin@voicejobportal.in', 'Priya Verma (Support Executive)', '$2y$10$6e25J2JfgWiyicRp0tdtJe/ci3N7MR4PylPbB7Of8D.nD64FFLKCq', 'subadmin', 'active', NOW())
ON DUPLICATE KEY UPDATE `status` = VALUES(`status`), `password` = VALUES(`password`);

-- 2. Seed Recruiter Profile
INSERT INTO `recruiter_profiles` (`id`, `user_id`, `company`, `contact_person`, `mobile`, `email`, `id_proof`, `approval_status`, `created_at`) VALUES
(1, 2, 'Bihar Logistics & Services Pvt Ltd', 'Ramesh Sharma', '9876543210', 'ramesh@biharlogistics.in', 'bihar_reg_certificate.pdf', 'approved', NOW())
ON DUPLICATE KEY UPDATE `company` = VALUES(`company`);

-- 3. Seed Sample Seeker Profile
INSERT INTO `seeker_profiles` (`id`, `user_id`, `name`, `age`, `gender`, `mobile`, `city`, `district`, `skill`, `experience_years`, `prev_employer`, `expected_salary`, `preferred_location`, `availability`, `education`, `has_vehicle_tools`, `photo`, `created_at`) VALUES
(1, 3, 'Amit Kumar', 28, 'male', '9123456780', 'Patna', 'Patna', 'Driver', 4.5, 'Patna Cab Services', 18000, 'Patna, Danapur, Hajipur', 'immediate', '10th Pass', 'Has 4-wheeler commercial license and Android smartphone', 'default_avatar.png', NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 4. Seed 15 Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `status`, `created_at`) VALUES
(1, 'Commercial Driver', 'driver', 'icon-truck', 'active', NOW()),
(2, 'Certified Welder', 'welder', 'icon-flame', 'active', NOW()),
(3, 'Cook / Chef', 'cook', 'icon-utensils', 'active', NOW()),
(4, 'Mason / Mistri', 'mason', 'icon-trowel', 'active', NOW()),
(5, 'Electrician', 'electrician', 'icon-bolt', 'active', NOW()),
(6, 'Security Guard', 'guard', 'icon-shield', 'active', NOW()),
(7, 'Plumber', 'plumber', 'icon-wrench', 'active', NOW()),
(8, 'Carpenter / Badhai', 'carpenter', 'icon-hammer', 'active', NOW()),
(9, 'Painter', 'painter', 'icon-brush', 'active', NOW()),
(10, 'Tailor / Darzi', 'tailor', 'icon-scissors', 'active', NOW()),
(11, 'Auto / Bike Mechanic', 'mechanic', 'icon-gear', 'active', NOW()),
(12, 'Delivery Executive', 'delivery-boy', 'icon-motorcycle', 'active', NOW()),
(13, 'Housekeeping & Cleaner', 'cleaner', 'icon-broom', 'active', NOW()),
(14, 'Construction Helper', 'helper', 'icon-hardhat', 'active', NOW()),
(15, 'Security Supervisor', 'security-supervisor', 'icon-user-check', 'active', NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 5. Seed 20 Bihar Cities with Districts
INSERT INTO `cities` (`id`, `name`, `district`, `state`, `status`, `created_at`) VALUES
(1, 'Patna', 'Patna', 'Bihar', 'active', NOW()),
(2, 'Gaya', 'Gaya', 'Bihar', 'active', NOW()),
(3, 'Bhagalpur', 'Bhagalpur', 'Bihar', 'active', NOW()),
(4, 'Muzaffarpur', 'Muzaffarpur', 'Bihar', 'active', NOW()),
(5, 'Purnia', 'Purnia', 'Bihar', 'active', NOW()),
(6, 'Darbhanga', 'Darbhanga', 'Bihar', 'active', NOW()),
(7, 'Bihar Sharif', 'Nalanda', 'Bihar', 'active', NOW()),
(8, 'Arrah', 'Bhojpur', 'Bihar', 'active', NOW()),
(9, 'Begusarai', 'Begusarai', 'Bihar', 'active', NOW()),
(10, 'Katihar', 'Katihar', 'Bihar', 'active', NOW()),
(11, 'Munger', 'Munger', 'Bihar', 'active', NOW()),
(12, 'Chhapra', 'Saran', 'Bihar', 'active', NOW()),
(13, 'Danapur', 'Patna', 'Bihar', 'active', NOW()),
(14, 'Saharsa', 'Saharsa', 'Bihar', 'active', NOW()),
(15, 'Sasaram', 'Rohtas', 'Bihar', 'active', NOW()),
(16, 'Hajipur', 'Vaishali', 'Bihar', 'active', NOW()),
(17, 'Dehri', 'Rohtas', 'Bihar', 'active', NOW()),
(18, 'Bettiah', 'West Champaran', 'Bihar', 'active', NOW()),
(19, 'Motihari', 'East Champaran', 'Bihar', 'active', NOW()),
(20, 'Siwan', 'Siwan', 'Bihar', 'active', NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 6. Seed 10 Sample Jobs
INSERT INTO `jobs` (`id`, `recruiter_id`, `title`, `category_id`, `description`, `vacancies`, `salary_min`, `salary_max`, `city`, `district`, `experience_required`, `shift`, `last_date`, `status`, `featured`, `created_at`) VALUES
(1, 2, 'Heavy Commercial Vehicle Driver', 1, 'Looking for experienced heavy commercial truck and delivery van drivers for intrastate routes across Bihar. Valid commercial driving license required.', 5, 18000, 24000, 'Patna', 'Patna', 3.0, 'day', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', 1, NOW()),
(2, 2, 'Industrial ARC / MIG Welder', 2, 'Urgent requirement for certified welders for steel fabrication unit. Must have good experience in ARC and MIG welding on MS pipes and frames.', 4, 16000, 22000, 'Begusarai', 'Begusarai', 2.0, 'day', DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'active', 1, NOW()),
(3, 2, 'Residential & Commercial Electrician', 5, 'Require skilled electrician for wiring, panel fitting, and inverter maintenance in residential societies.', 3, 14000, 19000, 'Muzaffarpur', 'Muzaffarpur', 1.5, 'flexible', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active', 0, NOW()),
(4, 2, 'Head Cook for North Indian Cuisine', 3, 'Reputed highway hotel requires an experienced cook capable of cooking pure veg and non-veg North Indian meals for high volume orders.', 2, 18000, 25000, 'Gaya', 'Gaya', 4.0, 'rotational', DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'active', 1, NOW()),
(5, 2, 'Security Guard for Industrial Warehouse', 6, 'Night shift and day shift security guards needed for logistics warehouse. Height minimum 5ft 7in, ex-servicemen preferred but freshers welcome.', 8, 12000, 15000, 'Hajipur', 'Vaishali', 0.0, 'rotational', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', 0, NOW()),
(6, 2, 'Sanitary & Pipe Fitting Plumber', 7, 'Immediate hiring for plumbing technicians for newly constructed apartment complex. Tools will be provided.', 3, 15000, 20000, 'Bhagalpur', 'Bhagalpur', 2.0, 'day', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active', 0, NOW()),
(7, 2, 'Two-Wheeler Delivery Executive', 12, 'Urgent requirement for parcel and food delivery executives. Must own a motorcycle and valid driving license. Fuel allowance provided.', 15, 15000, 22000, 'Patna', 'Patna', 0.5, 'flexible', DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'active', 1, NOW()),
(8, 2, 'Building Construction Mason (Mistri)', 4, 'Master mason required for brick laying, plaster work, and marble fixing on ongoing multi-story construction site.', 6, 20000, 26000, 'Darbhanga', 'Darbhanga', 5.0, 'day', DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'active', 0, NOW()),
(9, 2, 'Auto Mechanic for 4-Wheeler Workshop', 11, 'Skilled mechanic needed for car servicing, suspension, and brake overhaul at multi-brand car workshop.', 2, 17000, 23000, 'Arrah', 'Bhojpur', 3.0, 'day', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active', 0, NOW()),
(10, 2, 'Furniture & Interior Carpenter', 8, 'Experienced carpenter for modular kitchen fitting, wardrobe making, and interior wooden finishes.', 3, 16000, 21000, 'Purnia', 'Purnia', 2.5, 'day', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', 0, NOW())
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- 7. Seed Initial Roles & Permissions
INSERT INTO `roles_permissions` (`role`, `permission`, `created_at`) VALUES
('admin', 'all', NOW()),
('admin', 'manage_users', NOW()),
('admin', 'manage_jobs', NOW()),
('admin', 'manage_categories', NOW()),
('admin', 'view_reports', NOW()),
('recruiter', 'post_jobs', NOW()),
('recruiter', 'manage_own_jobs', NOW()),
('recruiter', 'view_applicants', NOW()),
('recruiter', 'update_application_status', NOW()),
('seeker', 'view_jobs', NOW()),
('seeker', 'apply_jobs', NOW()),
('seeker', 'edit_profile', NOW()),
('seeker', 'view_own_applications', NOW())
ON DUPLICATE KEY UPDATE `permission` = VALUES(`permission`);

-- 8. Seed Sub-Admin Assigned Permissions
INSERT INTO `admin_permissions` (`user_id`, `permission`, `created_at`) VALUES
(4, 'manage_seekers', NOW()),
(4, 'manage_recruiters', NOW()),
(4, 'manage_jobs', NOW()),
(4, 'manage_applications', NOW()),
(4, 'view_logs', NOW())
ON DUPLICATE KEY UPDATE `permission` = VALUES(`permission`);

-- 9. Seed Default System Configuration
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('job_approval_required', '0', 'Require administrator approval before newly posted recruiter jobs go active')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

SET FOREIGN_KEY_CHECKS = 1;
