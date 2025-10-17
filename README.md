# INSEA QCM Management System

A comprehensive web platform for managing Multiple Choice Questions (MCQs) and student assessments at the National Institute of Statistics and Applied Economics (INSEA).

## Table of Contents
- [Project Overview](#project-overview)
- [Features](#features)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Setup Instructions](#setup-instructions)
- [Usage](#usage)
- [Multilingual Support](#multilingual-support)
- [Contact](#contact)

## Project Overview
This project is an educational platform designed for INSEA, providing a robust MCQ management system for both students and administrators. The platform enables efficient creation, management, and evaluation of MCQs, student registration, and performance tracking. It aims to modernize and streamline the assessment process within the institution.

### Objectives
- Digitize and automate MCQ-based assessments for students and faculty.
- Provide real-time analytics and feedback on student performance.
- Simplify student and MCQ management for administrators.
- Support multiple languages to serve a diverse academic community.

## Features
### Student Portal
- **Account Registration & Login:** Students can securely create accounts and log in to access personalized features.
- **MCQ Participation:** Students can take available MCQ tests, see their scores instantly, and review their answers.
- **Results & Progress Tracking:** Visualize performance history, completed MCQs, and detailed analytics on strengths and weaknesses.
- **Profile Management:** Update personal information and upload a profile photo.
- **Multilingual Interface:** Change platform language at any time.

### Admin Portal
- **Admin Authentication:** Secure login for administrators.
- **Student Management:** Add, edit, view, and delete student records. View student profiles and academic progress.
- **MCQ Management:** Create, update, and delete MCQs and questions. Assign MCQs to specific student groups or levels.
- **Results & Analytics:** Access dashboards with statistics on student participation, scores, and MCQ performance. Export data if needed.
- **Dashboard:** Quick overview of total students, MCQs, questions, and recent activity.

### General Features
- **Role-Based Access Control:** Students and admins have distinct permissions and dashboards.
- **Contact & Feedback:** Users can send messages or suggestions via a contact form.
- **Privacy & Security:** User data is protected, and privacy policies are clearly stated.
- **Terms of Use:** Legal terms are accessible for all users.
  - Detailed analytics and statistics
  - Privacy policy and terms of use
  - Contact form for support or suggestions

## Technology Stack
- **Backend:** PHP (OOP, PDO for secure and efficient database access, session management)
- **Frontend:** HTML5, CSS3, JavaScript (with responsive design for desktop and mobile)
- **Database:** MySQL (relational schema for users, MCQs, results, etc.)
- **Languages Supported:** English, French, Spanish, Arabic
- **Other:** File uploads for student photos, session management for authentication

## Project Structure
```
projet_web/
│
├── admin/             # Admin dashboard, MCQ & student management, analytics
│   ├── dashboard.php
│   ├── students.php
│   ├── qcm.php
│   └── ...
├── assets/            # Static resources: CSS, JS, images, icons
├── auth/              # Authentication: login, register, logout
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/            # Configuration files (database, language settings)
│   ├── database.php
│   └── languages.php
├── includes/          # Shared includes (header, footer, session checks)
├── lang/              # Multilingual translation files (en.php, fr.php, es.php, ar.php)
├── student/           # Student dashboard, MCQ participation, results
│   ├── dashboard.php
│   ├── view_results.php
│   └── ...
├── uploads/           # Uploaded photos for student profiles
├── index.php          # Landing page
├── contact.php        # Contact form
├── privacy.php        # Privacy policy
├── terms.php          # Terms of use
└── ...
```

## Setup Instructions
1. **Clone the Repository:**
   - Download or clone the project files to your web server directory (e.g., `htdocs` for XAMPP).
2. **Database Setup:**
   - Create a MySQL database named `insea20242025` (or update the name in `config/database.php`).
   - Import the provided SQL schema to create tables for students, admins, MCQs, questions, attempts, etc.
   - Ensure database credentials in `config/database.php` match your local server.
3. **Configure Permissions:**
   - Make sure the `uploads/` directory is writable (for student photo uploads).
   - Set appropriate permissions for configuration files to protect sensitive data.
4. **Web Server:**
   - Host on a server running PHP 7.x or higher and MySQL.
   - Open `index.php` in your browser to access the platform.

## Usage
### For Students
- **Registration:** Fill out the registration form with your details, including uploading a profile photo.
- **Login:** Enter your credentials to access your dashboard.
- **Take MCQs:** Select available MCQs, answer questions, and submit. Results are shown instantly.
- **View Results:** Access your performance history, see detailed analytics, and download results if needed.
- **Profile:** Update your personal information and change your password.

### For Administrators
- **Login:** Securely log in to the admin dashboard.
- **Manage Students:** Add new students, update details, reset passwords, or remove accounts.
- **Create & Manage MCQs:** Add new MCQs, edit questions, assign to groups, and monitor participation.
- **Analytics:** Use the dashboard to monitor student activity, MCQ completion rates, and overall statistics.

### General Usage
- **Language Selection:** Use the language selector to switch between English, French, Spanish, and Arabic at any time.
- **Contact:** Use the contact form for support or to send suggestions.

## Multilingual Support
The platform supports English, French, Spanish, and Arabic. All interface text, forms, and messages are dynamically translated based on user selection. The language can be changed at any time from any page, and the preference is saved for future visits.

## Contact
For questions, suggestions, or support, please contact:
**Fatimazohra KAJJOUT**  
Email: fatimazohrakajjout@gmail.com

## Project Structure
```
projet_web/
│
├── admin/             # Admin dashboard and management tools
├── assets/            # Images, CSS, JavaScript, icons
├── auth/              # Authentication (login, register, logout)
├── config/            # Configuration files (database, languages)
├── includes/          # Shared PHP includes (header, footer)
├── lang/              # Language files for multilingual support
├── student/           # Student dashboard and MCQ modules
├── uploads/           # Uploaded student photos
├── index.php          # Main landing page
├── contact.php        # Contact form
├── privacy.php        # Privacy policy
├── terms.php          # Terms of use
└── ...
```

## Setup Instructions
1. **Clone the Repository:**
   - Download or clone the project files to your web server directory.
2. **Database Setup:**
   - Create a MySQL database (default: `insea20242025`).
   - Import the required tables (students, admins, MCQs, attempts, etc.).
   - Update `config/database.php` with your database credentials if needed.
3. **Configure Permissions:**
   - Ensure the `uploads/` directory is writable for photo uploads.
4. **Web Server:**
   - Deploy on a server with PHP 7.x+ and MySQL.
   - Access the platform via `index.php`.

## Usage
- **Students:** Register, log in, take MCQs, and view results.
- **Admins:** Log in, manage students, create/manage MCQs, view analytics.
- **Languages:** Switch language via the interface for a personalized experience.

## Multilingual Support
The platform supports English, French, Spanish, and Arabic. Language can be selected on any page, and all content is dynamically translated.

## Contact
For questions, suggestions, or support, please contact:
**Fatimazohra KAJJOUT**  
Email: fatimazohrakajjout@gmail.com
