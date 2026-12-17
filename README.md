# Employee Task Manager

A web-based task management application built using Core PHP, MySQL, Tailwind CSS, JavaScript and jQuery. It allows administrators to manage tasks and employees to view and update their assigned tasks.

## Technologies

- PHP 8
- MySQL
- PDO
- Tailwind CSS
- JavaScript
- jQuery
- AJAX
- REST API

## Features

### Admin

- Login and logout
- Create, view, update and delete tasks
- Assign tasks to employees
- Search tasks by title
- Filter tasks by status and priority
- Pagination with 5 tasks per page
- Delete confirmation

### Employee

- Login and logout
- View assigned tasks
- Search and filter tasks
- Update task status using AJAX without page reload
- Success and error messages
- Pagination with 5 tasks per page

### Validation and Security

- Client-side and server-side validation
- Session-based authentication
- Role-based authorization
- Task ownership validation
- Password hashing and verification
- PDO prepared statements
- HTML output escaping

## Installation

1. Install XAMPP with PHP 8.
2. Start Apache and MySQL.
3. Copy the `employee-task-manager` project folder into the `htdocs` directory.
4. Open phpMyAdmin and import `database.sql`.
5. Configure database credentials in `config/db.php` if required.
6. Open the application in your browser.

http://localhost/employee-task-manager/

### Default Database Configuration

- Host: localhost
- Database: employee_task_manager
- Username: root
- Password: Empty

### Tailwind CSS

The compiled Tailwind CSS file (`assets/style.css`) is included in the project. Node.js and Tailwind CSS installation are not required to run the application.

An internet connection is required to load jQuery from the CDN.

## API

### Endpoints

`GET /api/tasks.php`

Returns tasks based on the logged-in user's role.

`GET /api/tasks.php?status=pending`

Returns tasks filtered by status.

### Supported Status Values

- pending
- in_progress
- completed

### Access Rules

- The API requires an authenticated session.
- Admin can view all tasks.
- Employees can view only their assigned tasks.
- The response is returned in JSON format.

### HTTP Status Codes

- 200: Success
- 400: Invalid status
- 401: Unauthorized
- 403: Access denied
- 405: Method not allowed
- 500: Internal server error

## Test Credentials

Admin:
Email: admin@gmail.com
Password: admin@123

Employee 1:
Email: ram@gmail.com
Password: emp@123

Employee 2:
Email: chandana@gmail.com
Password: emp@123

## Future Improvements

- CSRF protection
- Automated testing
- Audit logging
- Improved exception handling