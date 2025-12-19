# Driving School Management System - Setup Guide

## Overview
This Laravel 11 + Filament v3 application manages a driving school with instructors, students, vehicles, and lessons.

## Installation Steps

### 1. Install Dependencies
```bash
composer install
```

### 2. Install Filament FullCalendar Plugin
```bash
composer require saade/filament-fullcalendar
```

### 3. Publish Filament Assets
```bash
php artisan filament:install --panels
```

### 4. Run Migrations
```bash
php artisan migrate
```

### 5. Create Admin User
```bash
php artisan make:filament-user
```

## Database Structure

### Users Table
- **Roles**: `admin`, `instructor`, `student`
- **Fields**: name, email, password, role, phone, address
- **Student-specific**: `preferred_transmission` (manual/auto)
- **Instructor-specific**: `working_hours_start`, `working_hours_end`

### Vehicles Table
- **Fields**: make, model, transmission (manual/auto), license_plate (unique), is_active
- **Relationships**: Has many Lessons

### Lessons Table
- **Fields**: student_id, instructor_id, vehicle_id, start_time, end_time, status
- **Status**: pending, confirmed, completed, no_show
- **Relationships**: Belongs to User (student & instructor), Belongs to Vehicle

## Core Features

### 1. Conflict Checker Service (`app/Services/LessonConflictChecker.php`)
- Checks instructor availability with 15-minute travel buffer
- Checks vehicle availability with 15-minute travel buffer
- Validates both simultaneously

### 2. Validation Rule (`app/Rules/NoLessonConflict.php`)
- Custom validation rule for lesson scheduling
- Prevents double-booking of instructors and vehicles
- Includes travel buffer in calculations

### 3. Filament Resources

#### VehicleResource
- Full CRUD operations
- Filter by transmission type and active status
- Shows lesson count per vehicle

#### LessonResource
- **Header Widget**: Shows total lessons today, confirmed today, completed today
- **Vehicle Dropdown**: Automatically filters by student's preferred transmission type
- **Calendar View**: Full calendar integration using `filament-fullcalendar`
- **Tabs**: All, Today, Pending, Confirmed, Completed
- **Conflict Validation**: Automatically validates on create/edit

### 4. SuggestGap Action
- Located in header actions of LessonResource
- Finds available time slots for instructors
- Considers:
  - Instructor's working hours
  - Existing lessons (with travel buffer)
  - Requested lesson duration
- Displays suggestions in the form

## Usage

### Creating a Lesson
1. Navigate to Lessons → Create
2. Select a Student (this filters available vehicles)
3. Select an Instructor
4. Vehicle dropdown will show only vehicles matching student's transmission preference
5. Set start/end times
6. System automatically validates for conflicts

### Using SuggestGap
1. Click "Suggest Gap" button in Lessons list
2. Select an Instructor
3. Choose lesson duration
4. Select a date
5. View suggested time slots in the form

### Calendar View
1. Click "Calendar View" button in Lessons list
2. View lessons in month/week/day/list views
3. Click on events to edit lessons
4. Color-coded by status:
   - Amber: Pending
   - Green: Confirmed
   - Blue: Completed
   - Red: No Show

## Model Relationships

### User Model
- `studentLessons()` - Has many lessons as student
- `instructorLessons()` - Has many lessons as instructor
- `lessons()` - Dynamic relationship based on role

### Vehicle Model
- `lessons()` - Has many lessons
- `full_name` accessor - Returns "Make Model"

### Lesson Model
- `student()` - Belongs to User
- `instructor()` - Belongs to User
- `vehicle()` - Belongs to Vehicle
- `overlapsWith()` - Checks time overlap
- `durationInMinutes` accessor

## Important Notes

1. **Travel Buffer**: 15 minutes automatically added between lessons
2. **Vehicle Filtering**: Only active vehicles matching student's transmission preference are shown
3. **Conflict Checking**: Only checks `pending` and `confirmed` lessons
4. **Working Hours**: Instructors can set custom working hours; defaults to 9 AM - 5 PM

## Next Steps

1. Set up authentication and authorization
2. Configure Filament panel settings
3. Add seeders for test data
4. Customize Filament theme if needed
5. Add additional features as required

