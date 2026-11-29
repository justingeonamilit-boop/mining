# TODO: Modify Login System for Employee ID and Last Name Authentication

## Steps to Complete

- [x] Add `employee_id` field to User model and migration
- [x] Modify `LoginRequest` to use `employee_id` instead of `email`
- [x] Update `authenticate` method to query Worker model and check last name as password
- [x] Update login view to use `employee_id` field
- [x] Update throttle key to use `employee_id`
- [x] Update seeders to create users with `employee_id`
- [x] Test the login functionality - Fixed admin section visibility issue
- [x] Fix check-in/check-out affecting admin dashboard - Implemented Laravel API for attendance tracking
