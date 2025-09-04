# Ultra-Simplified E-Learning Platform Development Plan (Enhanced)

## FOUNDATION PHASES

### Phase 0A: Project Folder Structure (1 session)
**Single Focus:** Create empty folder structure only
- Create root project directory
- Create 4 empty folders: `/public`, `/includes`, `/uploads`, `/assets`
- Create empty `.gitignore` file
- **Test:** Verify all 4 folders exist in project root
- **Deliverable:** Empty folder structure

### Phase 0B: Basic Index File (1 session)
**Single Focus:** Create placeholder homepage
- Create `index.php` with simple HTML5 structure
- Add "Coming Soon - E-Learning Platform" message
- Include basic meta tags and title
- **Test:** Open index.php in browser, verify page displays
- **Deliverable:** Working placeholder homepage

### Phase 0C: Database Configuration File (1 session)
**Single Focus:** Database connection settings only
- Create `config.php` with database connection variables
- Add error reporting settings
- Include timezone settings
- **Test:** Check file exists and has no syntax errors
- **Deliverable:** Database configuration file

### Phase 0D: Core Database Tables (1 session)
**Single Focus:** Create essential user and grade tables only
- Create `database_schema.sql` with ONLY 3 tables:
  - `grades` table (id, name, order_num, created_at)
  - `users` table (id, username, email, password, role, grade_id, premium_status, premium_expires_at, language_preference, created_at, updated_at)
  - `subjects` table (id, name, description, grade_id, premium_required, order_num, created_at)
- **Test:** Review SQL syntax for these 3 tables
- **Deliverable:** Basic database schema

### Phase 0E: Database Connection Test (1 session)
**Single Focus:** Establish and test database connectivity
- Create `db_connect.php` with PDO connection
- Create `test_connection.php` to verify connection works
- Execute the 3-table schema creation
- **Test:** Run test_connection.php, verify tables created
- **Deliverable:** Working database connection

## AUTHENTICATION FOUNDATION

### Phase 1A: Registration Form HTML (1 session)
**Single Focus:** Create registration form structure only
- Create `register.php` with HTML form only
- 4 fields: username, email, password, grade (dropdown)
- Basic Bootstrap 5 CDN integration
- **Test:** Form displays correctly in browser
- **Deliverable:** Registration form HTML

### Phase 1B: Registration Processing (1 session)
**Single Focus:** Process registration form submission
- Add PHP processing code to `register.php`
- Handle form submission with password hashing
- Insert users with default role='student', premium_status=0, grade_id from form
- **Test:** Submit form, verify user appears in database with grade
- **Deliverable:** Working user registration

### Phase 1C: Login Form HTML (1 session)
**Single Focus:** Create login form structure only
- Create `login.php` with HTML form only
- 2 fields: email, password
- Include basic styling with Bootstrap
- **Test:** Form displays correctly in browser
- **Deliverable:** Login form HTML

### Phase 1D: Login Processing (1 session)
**Single Focus:** Process login form submission
- Add PHP processing code to `login.php`
- Implement session start and user verification
- Set session variables on successful login
- **Test:** Login with registered user, verify session data
- **Deliverable:** Working login system

### Phase 1E: Authentication Helpers (1 session)
**Single Focus:** Create reusable authentication functions
- Create `auth.php` with 5 simple functions:
  - `isLoggedIn()` - check if user is logged in
  - `requireLogin()` - redirect if not logged in  
  - `getUserRole()` - get current user's role
  - `getUserGrade()` - get current user's grade_id
  - `isPremium()` - check if user has premium status
- **Test:** Test each function individually
- **Deliverable:** Authentication helper functions

### Phase 1F: Logout Functionality (1 session)
**Single Focus:** Create logout system
- Create `logout.php` to destroy session
- Add redirect to homepage after logout
- **Test:** Login, then logout, verify session destroyed
- **Deliverable:** Working logout system

## LAYOUT FOUNDATION

### Phase 2A: HTML Template Header (1 session)
**Single Focus:** Create reusable header template
- Create `includes/header.php` with HTML5 doctype
- Include Bootstrap 5 CDN links
- Add basic meta tags and responsive viewport
- **Test:** Include header in a test page, verify Bootstrap loads
- **Deliverable:** Reusable HTML header

### Phase 2B: Navigation Bar Structure (1 session)
**Single Focus:** Create navigation HTML structure only
- Add Bootstrap navbar HTML to header.php
- Include placeholder links (no functionality yet)
- Brand logo area and basic menu structure
- **Test:** Navigation displays correctly on desktop/mobile
- **Deliverable:** Navigation HTML structure

### Phase 2C: HTML Template Footer (1 session)
**Single Focus:** Create reusable footer template
- Create `includes/footer.php` with basic footer content
- Include copyright and basic links
- Add Bootstrap footer styling
- **Test:** Include footer in a test page, verify display
- **Deliverable:** Reusable HTML footer

### Phase 2D: Homepage Content Structure (1 session)
**Single Focus:** Update index.php with static content blocks
- Update `index.php` to include header and footer
- Add 4 static sections: Hero, About, Features, Testimonials
- Use placeholder text and Bootstrap grid
- **Test:** Homepage displays all sections correctly
- **Deliverable:** Complete static homepage

## CORE TABLES EXPANSION

### Phase 3A: Module Tables Schema (1 session)
**Single Focus:** Add module-related tables to database
- Create `modules_schema.sql` with 3 tables:
  - `teacher_subjects` (id, teacher_id, subject_id, assigned_at, assigned_by)
  - `modules` (id, subject_id, name, description, order_num, created_by, created_at)
  - `lessons` (id, module_id, title, video_url, pdf_path, teacher_id, order_num, created_at)
- Execute schema addition
- **Test:** Verify new tables exist in database
- **Deliverable:** Module database tables

### Phase 3B: Application Tables Schema (1 session)
**Single Focus:** Add teacher application tables
- Create `applications_schema.sql` with 2 tables:
  - `teacher_applications` (id, user_id, experience, motivation, status, reviewed_by, reviewed_at, created_at)
  - `teacher_application_subjects` (id, application_id, subject_id)
- Execute schema addition
- **Test:** Verify tables exist and have correct structure
- **Deliverable:** Teacher application tables

### Phase 3C: Session Tables Schema (1 session)
**Single Focus:** Add live session table
- Create `sessions_schema.sql` with 1 table:
  - `live_sessions` (id, subject_id, teacher_id, title, description, session_datetime, meeting_link, recording_url, pdf_path, created_at)
- Execute schema addition
- **Test:** Verify table exists with correct structure
- **Deliverable:** Live sessions table

### Phase 3D: Submission Tables Schema (1 session)
**Single Focus:** Add submission-related tables
- Create `submissions_schema.sql` with 4 tables:
  - `exercises` (id, module_id, title, description, teacher_id, due_date, created_at)
  - `exercise_submissions` (id, exercise_id, user_id, file_path, status, submitted_at)
  - `exercise_messages` (id, submission_id, sender_id, message_type, message_text, file_path, meeting_datetime, meeting_link, created_at)
  - `payment_requests` (id, user_id, phone_number, amount, status, processed_by, processed_at, notes, created_at)
- Execute schema addition
- **Test:** Verify all tables exist with correct structure
- **Deliverable:** Submission and payment tables

### Phase 3E: Quiz Tables Schema (1 session)
**Single Focus:** Add quiz-related tables
- Create `quiz_schema.sql` with 3 tables:
  - `quizzes` (id, lesson_id, title, created_by, created_at)
  - `quiz_questions` (id, quiz_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, order_num)
  - `quiz_attempts` (id, quiz_id, user_id, score, total_questions, completed_at)
- Execute schema addition
- **Test:** Verify all tables exist with correct structure
- **Deliverable:** Quiz database tables

### Phase 3F: Notification Tables Schema (1 session)
**Single Focus:** Add notification system table
- Create `notifications_schema.sql` with 1 table:
  - `notifications` (id, user_id, type, title, message, related_id, is_read, created_at)
- Execute schema addition
- **Test:** Verify table exists with correct structure
- **Deliverable:** Notification database table

### Phase 3G: System Settings Table Schema (1 session)
**Single Focus:** Add system settings table
- Create `settings_schema.sql` with 1 table:
  - `system_settings` (id, setting_key, setting_value, updated_at, updated_by)
- Execute schema addition
- **Test:** Verify table exists with correct structure
- **Deliverable:** System settings table

## STUDENT INTERFACE

### Phase 4A: Student Dashboard HTML (1 session)
**Single Focus:** Create student dashboard structure
- Create `dashboard.php` with authentication check
- Include header/footer templates
- Add welcome message area and navigation cards layout
- **Test:** Access dashboard (redirects to login if not logged in)
- **Deliverable:** Student dashboard HTML structure

### Phase 4B: Dashboard Navigation Cards (1 session)
**Single Focus:** Add navigation cards to dashboard
- Add 4 Bootstrap cards: "Browse Subjects", "Live Sessions", "My Profile", "Payment"
- Include icons and descriptions
- Add premium status badge
- **Test:** Dashboard displays all cards correctly
- **Deliverable:** Complete student dashboard

### Phase 4C: Sample Data Insertion (1 session)
**Single Focus:** Insert sample grades and subjects data
- Create `sample_data.sql` with:
  - 3 grades (7th, 8th, 9th)
  - 5 subjects (linked to grades)
  - 2 premium subjects and 3 free subjects
- Execute data insertion
- **Test:** Query subjects table, verify data with grade relationships
- **Deliverable:** Sample data in database

### Phase 4D: Subjects Listing Page (1 session)
**Single Focus:** Display subjects for student's grade
- Create `subjects.php` to fetch and display subjects
- Show only subjects matching student's grade
- Show subjects as Bootstrap cards
- Add premium badges for premium subjects
- **Test:** Browse subjects page, verify only grade-appropriate subjects display
- **Deliverable:** Subjects browsing interface

### Phase 4E: Subject Access Control (1 session)
**Single Focus:** Implement premium subject restrictions
- Add access control to subjects.php
- Blur or disable premium subjects for free users
- Add "Upgrade to Premium" messaging
- **Test:** View subjects as free user, verify restrictions apply
- **Deliverable:** Subject access control

## MANAGER INTERFACE

### Phase 5A: Manager Authentication Check (1 session)
**Single Focus:** Create manager access control
- Add manager role checking to auth.php
- Create `requireManager()` function
- **Test:** Test function with different user roles
- **Deliverable:** Manager authentication function

### Phase 5B: Manager Dashboard HTML (1 session)
**Single Focus:** Create manager dashboard structure
- Create `manager/index.php` with manager authentication
- Include header/footer and manager navigation
- Add welcome message and management cards
- **Test:** Access as manager, verify dashboard displays
- **Deliverable:** Manager dashboard HTML

### Phase 5C: User Management Interface (1 session)
**Single Focus:** Create user listing page
- Create `manager/users.php` to display users table
- Show username, email, role, grade, premium status
- Basic table layout with Bootstrap
- **Test:** View users page, verify all users display
- **Deliverable:** User listing interface

### Phase 5D: Premium Status Toggle (1 session)
**Single Focus:** Add premium status toggle functionality
- Add toggle buttons to users table
- Include premium expiry date field
- Implement AJAX or form submission for status changes
- Update database premium_status and premium_expires_at fields
- **Test:** Toggle user premium status, verify database update
- **Deliverable:** Premium status management

### Phase 5E: Content Management Interface (1 session)
**Single Focus:** Create basic content management for grades and subjects
- Create `manager/content.php` with tabs for grades and subjects
- Display current grades and subjects in tables
- Add basic add/edit/delete buttons (forms only, no processing yet)
- **Test:** View content management page, verify tables display
- **Deliverable:** Content management interface structure

### Phase 5F: Grade Management Processing (1 session)
**Single Focus:** Add grade creation and editing functionality
- Add processing to `manager/content.php` for grade operations
- Handle add, edit, delete operations for grades table
- Basic validation and error handling
- **Test:** Add/edit/delete grades, verify database updates
- **Deliverable:** Grade management functionality

### Phase 5G: Subject Management Processing (1 session)
**Single Focus:** Add subject creation and editing functionality
- Add processing to `manager/content.php` for subject operations
- Handle add, edit, delete operations for subjects table
- Link subjects to grades with dropdown selection
- **Test:** Add/edit/delete subjects, verify database updates and grade linking
- **Deliverable:** Subject management functionality

## TEACHER APPLICATION SYSTEM

### Phase 6A: Teacher Application (log in for teachers) Form HTML (1 session)
**Single Focus:** Create teacher application form structure
- Create `teacher-apply.php` with authentication check
- Form fields: subjects (checkboxes by grade), experience, motivation
- Group subjects by grade in the form
- Basic form validation with HTML5
- **Test:** Form displays correctly for logged-in users
- **Deliverable:** Teacher application form HTML

### Phase 6B: Teacher Application Processing (1 session)
**Single Focus:** Process teacher application submissions
- Add PHP processing to teacher-apply.php
- Insert application with 'pending' status
- Insert selected subjects into teacher_application_subjects
- Handle form validation and error messages
- **Test:** Submit application, verify stored in both tables
- **Deliverable:** Teacher application processing

### Phase 6C: Teacher Applications Management Interface (1 session)
**Single Focus:** Create applications listing for managers
- Create `manager/teacher-requests.php` to list pending applications
- Display applicant info and requested subjects
- Basic table layout with application details
- **Test:** View applications as manager
- **Deliverable:** Teacher applications listing

### Phase 6D: Teacher Application Approval (1 session)
**Single Focus:** Implement application approval workflow
- Add approve/reject buttons to applications listing
- Update application status and user role upon approval
- Insert approved subjects into teacher_subjects table
- Track reviewed_by and reviewed_at
- **Test:** Approve application, verify user becomes teacher and subjects assigned
- **Deliverable:** Teacher approval workflow

## TEACHER MANAGEMENT SYSTEM

### Phase 6E: Teacher Management Interface (1 session)
**Single Focus:** Create interface for managing current teachers
- Create `manager/teachers.php` to list all current teachers
- Display teacher info, assigned subjects, assignment dates
- Show teacher statistics (subjects count, assignment history)
- Basic table layout with teacher information
- **Test:** View teachers page as manager, verify all teachers display
- **Deliverable:** Teacher management interface

### Phase 6F: Teacher Subject Assignment Management (1 session)
**Single Focus:** Manage teacher-subject assignments
- Add assign/unassign subject buttons to teachers listing
- Create assignment form with subject selection by grade
- Handle assignment/unassignment with proper validation
- Track assignment history and prevent duplicates
- **Test:** Assign/unassign subjects to teachers, verify database updates
- **Deliverable:** Teacher subject assignment functionality

### Phase 6G: Teacher Profile Management (1 session)
**Single Focus:** Edit teacher profiles and roles
- Add edit teacher profile functionality
- Allow managers to update teacher information
- Include role management (teacher → student, etc.)
- Add deactivation/activation of teacher accounts
- Implement complete teacher account deletion with confirmation
- **Test:** Edit teacher profiles, delete accounts, verify changes saved correctly
- **Deliverable:** Teacher profile management system

## TEACHER INTERFACE FOUNDATION

### Phase 7A: Teacher Dashboard HTML (1 session)
**Single Focus:** Create teacher dashboard structure
- Create `teacher/index.php` with teacher authentication
- Include header/footer and teacher navigation
- Add welcome message and teaching tools cards
- **Test:** Access as approved teacher, verify dashboard displays
- **Deliverable:** Teacher dashboard HTML

### Phase 7B: Teacher Subject Assignment Display (1 session)
**Single Focus:** Show teacher's assigned subjects
- Create `teacher/my-subjects.php` to list assigned subjects
- Query teacher_subjects table for assignments
- Display subjects grouped by grade
- Display as cards with basic subject information
- **Test:** View assigned subjects as teacher
- **Deliverable:** Teacher subjects display

### Phase 7C: Sample Modules Data (1 session)
**Single Focus:** Insert sample modules data
- Create sample modules linked to existing subjects
- Insert via `sample_modules.sql`
- 2-3 modules per subject with proper order_num
- **Test:** Query modules table, verify data exists
- **Deliverable:** Sample modules in database

### Phase 7D: Module Management Interface (1 session)
**Single Focus:** Create module listing for teachers
- Create `teacher/modules.php?subject_id=X` to list modules
- Display modules for specific subject
- Add basic module information display
- **Test:** View modules for assigned subject
- **Deliverable:** Module listing interface

## LESSON MANAGEMENT

### Phase 8A: Lesson Upload Form HTML (1 session)
**Single Focus:** Create lesson upload form structure
- Create `teacher/add-lesson.php` with form HTML
- Fields: module dropdown, title, video URL, PDF upload
- Include file upload handling setup
- **Test:** Form displays correctly for teachers
- **Deliverable:** Lesson upload form HTML

### Phase 8B: File Upload Directory Setup (1 session)
**Single Focus:** Set up file upload handling
- Create `/uploads/lessons/` directory structure
- Add file upload permissions and .htaccess
- Create upload helper functions
- **Test:** Verify directory permissions and access
- **Deliverable:** File upload infrastructure

### Phase 8C: Lesson Upload Processing (1 session)
**Single Focus:** Process lesson form submissions
- Add PHP processing to add-lesson.php
- Handle PDF file uploads to lessons directory
- Insert lesson data into database
- **Test:** Upload lesson with PDF, verify file storage and database
- **Deliverable:** Lesson upload functionality

### Phase 8D: Teacher Lessons Listing (1 session)
**Single Focus:** Display teacher's lessons
- Create `teacher/my-lessons.php` to list own lessons
- Group lessons by module/subject
- Basic table layout with lesson information
- **Test:** View lessons list as teacher
- **Deliverable:** Teacher lessons listing

### Phase 8E: Lesson Edit Form (1 session)
**Single Focus:** Create lesson editing capability
- Create `teacher/edit-lesson.php?id=X` with pre-populated form
- Allow updates to title, video URL, PDF replacement
- **Test:** Edit lesson, verify changes saved
- **Deliverable:** Lesson editing interface

### Phase 8F: Lesson Delete Function (1 session)
**Single Focus:** Implement lesson deletion
- Add delete confirmation and processing
- Remove associated files when deleting lesson
- **Test:** Delete lesson, verify removal from database and filesystem
- **Deliverable:** Lesson deletion functionality

## QUIZ MANAGEMENT

### Phase 8G: Quiz Creation Form (1 session)
**Single Focus:** Create quiz creation form for lessons
- Create `teacher/add-quiz.php?lesson_id=X` with form HTML
- Fields: quiz title, dynamic question fields
- Support for MCQ and True/False questions
- **Test:** Form displays correctly for teachers
- **Deliverable:** Quiz creation form HTML

### Phase 8H: Quiz Processing (1 session)
**Single Focus:** Process quiz creation
- Add PHP processing to add-quiz.php
- Insert quiz and questions into database
- Handle dynamic number of questions
- **Test:** Create quiz with questions, verify database storage
- **Deliverable:** Quiz creation functionality

### Phase 8I: Student Quiz Interface (1 session)
**Single Focus:** Create quiz taking interface
- Create `take-quiz.php?quiz_id=X` for students
- Display questions and collect answers
- Calculate and store score
- **Test:** Take quiz as student, verify score calculation
- **Deliverable:** Quiz taking functionality

## STUDENT LESSON VIEWING

### Phase 9A: Single Lesson Display (1 session)
**Single Focus:** Create lesson viewing interface
- Create `lesson.php?id=X` for single lesson display
- Embed YouTube video if URL provided
- Show lesson title, description, teacher info
- **Test:** View lesson page, verify video embed works
- **Deliverable:** Lesson viewing interface

### Phase 9B: PDF Download Functionality (1 session)
**Single Focus:** Implement PDF download for lessons
- Add secure PDF download link to lesson.php
- Check user permissions before allowing download
- **Test:** Download PDF as student, verify file downloads
- **Deliverable:** PDF download functionality

### Phase 9C: Module Lessons Navigation (1 session)
**Single Focus:** Create lessons listing within modules
- Create `lessons.php?module_id=X` to list module lessons
- Add next/previous lesson navigation
- **Test:** Navigate through lessons within a module
- **Deliverable:** Module lesson navigation

### Phase 9D: Lesson Quiz Display (1 session)
**Single Focus:** Show quiz link if lesson has quiz
- Update lesson.php to check for associated quiz
- Add "Take Quiz" button if quiz exists
- Show quiz score if already attempted
- **Test:** View lesson with quiz, verify quiz link appears
- **Deliverable:** Quiz integration in lessons

## EXERCISE SYSTEM

### Phase 10A: Exercise Creation Form (1 session)
**Single Focus:** Create exercise creation form for teachers
- Create `teacher/add-exercise.php` with form HTML
- Fields: module selection, title, description, due date
- Link to teacher's assigned modules only
- **Test:** Form displays correctly for teachers
- **Deliverable:** Exercise creation form

### Phase 10B: Exercise Processing (1 session)
**Single Focus:** Process exercise creation
- Add PHP processing to add-exercise.php
- Insert exercise with teacher_id
- **Test:** Create exercise, verify database storage
- **Deliverable:** Exercise creation functionality

### Phase 10C: Exercise Listing for Students (1 session)
**Single Focus:** Display exercises for modules
- Create `exercises.php?module_id=X` to list exercises
- Show exercise titles and due dates
- **Test:** View exercises for module as student
- **Deliverable:** Exercise listing interface

### Phase 10D: Exercise Submission Form (1 session)
**Single Focus:** Create exercise submission interface
- Create `submit-exercise.php?exercise_id=X` with file upload
- Handle file uploads to `/uploads/submissions/`
- **Test:** Submit exercise file, verify upload
- **Deliverable:** Exercise submission form

### Phase 10E: Submission Processing (1 session)
**Single Focus:** Process exercise submissions
- Store submissions in database with 'pending' status
- Link submissions to student and exercise
- **Test:** Submit exercise, verify database entry
- **Deliverable:** Submission processing

### Phase 10F: Teacher Submission Review Interface (1 session)
**Single Focus:** Create submission review for teachers
- Create `teacher/submissions.php` to view submissions
- Display student submissions for teacher's subjects
- **Test:** View submissions as teacher
- **Deliverable:** Submission review interface

### Phase 10G: Exercise Chat Interface (1 session)
**Single Focus:** Create chat-like communication system
- Create `exercise-chat.php?submission_id=X` for message exchange
- Display messages in chat format
- Add text message input form
- **Test:** Send message, verify display in chat
- **Deliverable:** Exercise chat interface

### Phase 10H: Teacher Response Options (1 session)
**Single Focus:** Add teacher response types to chat
- Update teacher's chat interface with response options:
  - Text message
  - Schedule meeting (date/time/link)
  - Attach file
- Store in exercise_messages table
- **Test:** Send different response types, verify storage
- **Deliverable:** Multiple response types in chat

### Phase 10I: Basic Notification Creation (1 session)
**Single Focus:** Add notification creation for exercise messages
- Create simple notification helper function
- Insert notification when new exercise message is sent
- Basic notification types: 'exercise_message', 'exercise_meeting'
- **Test:** Send exercise message, verify notification created in database
- **Deliverable:** Basic notification creation system

## LIVE SESSIONS

### Phase 11A: Live Session Form HTML (1 session)
**Single Focus:** Create session scheduling form
- Create `teacher/schedule-session.php` with form HTML
- Fields: subject selection, title, description, date, time, meeting link
- Only show teacher's assigned subjects
- **Test:** Form displays correctly for teachers
- **Deliverable:** Session scheduling form

### Phase 11B: Live Session Processing (1 session)
**Single Focus:** Process session scheduling
- Add PHP processing to schedule-session.php
- Insert sessions with subject_id into live_sessions table
- **Test:** Schedule session, verify database storage with subject link
- **Deliverable:** Session scheduling functionality

### Phase 11C: Live Sessions Calendar Display (1 session)
**Single Focus:** Display upcoming sessions for students
- Create `live-sessions.php` with sessions listing
- Show only sessions for student's grade subjects
- Display teacher, date, time, topic, subject
- **Test:** View live sessions as student
- **Deliverable:** Live sessions calendar

### Phase 11D: Session Access Control (1 session)
**Single Focus:** Implement premium access for live sessions
- Add premium check for session access
- Show join links only for premium users
- **Test:** View sessions as free/premium user, verify access control
- **Deliverable:** Session access control

### Phase 11E: Teacher Recording Upload Form (1 session)
**Single Focus:** Create interface for teachers to upload session recordings
- Create `teacher/upload-recording.php?session_id=X` with form HTML
- Fields: recording URL (YouTube/Vimeo), PDF file upload
- Include file upload handling for session PDFs
- **Test:** Form displays correctly for teachers
- **Deliverable:** Recording upload form HTML

### Phase 11F: Recording Upload Processing (1 session)
**Single Focus:** Process recording uploads
- Add PHP processing to upload-recording.php
- Handle PDF uploads to `/uploads/recordings/` directory
- Update live_sessions table with recording_url and pdf_path
- **Test:** Upload recording with PDF, verify database update and file storage
- **Deliverable:** Recording upload functionality

### Phase 11G: Past Sessions Viewing Interface (1 session)
**Single Focus:** Create student interface for viewing recorded sessions
- Create `recorded-sessions.php?subject_id=X` to list past sessions
- Display session title, teacher name, date, recording embed
- Show PDF download link if available
- Filter by student's grade subjects
- **Test:** View recorded sessions as student, verify video embed and PDF access
- **Deliverable:** Recorded sessions viewing interface

### Phase 11H: Recorded Sessions Navigation (1 session)
**Single Focus:** Add navigation between recorded sessions
- Add next/previous navigation to recorded-sessions.php
- Group sessions by subject with proper ordering
- Add session numbering and date sorting
- **Test:** Navigate between recorded sessions, verify proper ordering
- **Deliverable:** Recorded sessions navigation system

### Phase 11I: Calendar View for Live Sessions (1 session)
**Single Focus:** Create calendar-style view for sessions
- Create `calendar.php` to display sessions in calendar format
- Show both upcoming and past sessions
- Use simple table-based calendar layout
- Color-code sessions by subject
- **Test:** View calendar, verify sessions display on correct dates
- **Deliverable:** Calendar view for live sessions

## PAYMENT SYSTEM

### Phase 12A: Payment Request Form HTML (1 session)
**Single Focus:** Create D17 payment request form
- Create `payment-request.php` with phone number form
- Add Tunisian phone number format validation
- **Test:** Form displays and validates phone format
- **Deliverable:** Payment request form

### Phase 12B: Payment Request Processing (1 session)
**Single Focus:** Process payment requests
- Handle form submission and store in payment_requests table
- Set initial status as 'pending'
- **Test:** Submit payment request, verify database entry
- **Deliverable:** Payment request processing

### Phase 12C: Manager Payment Requests Interface (1 session)
**Single Focus:** Create payment requests management
- Create `manager/payment-requests.php` to list requests
- Display user info, phone, amount, status
- **Test:** View payment requests as manager
- **Deliverable:** Payment requests listing

### Phase 12D: Payment Approval System (1 session)
**Single Focus:** Implement payment approval workflow
- Add approve/reject buttons to payment requests
- Auto-update user premium_status and premium_expires_at upon approval
- Track processed_by and processed_at
- **Test:** Approve payment, verify premium status update
- **Deliverable:** Payment approval workflow

## USER PROFILE SYSTEM

### Phase 13A: Profile Display Page (1 session)
**Single Focus:** Create user profile view
- Create `profile.php` to display current user info
- Show username, email, role, grade (if student), premium status
- Show language preference
- Basic read-only profile display
- **Test:** View profile page, verify info displays correctly
- **Deliverable:** Profile display page

### Phase 13B: Profile Edit Form (1 session)
**Single Focus:** Create profile editing form
- Add edit form to profile.php
- Allow updates to username, email, and language preference
- **Test:** Profile edit form displays correctly
- **Deliverable:** Profile editing form

### Phase 13C: Profile Update Processing (1 session)
**Single Focus:** Process profile updates
- Handle profile form submissions
- Update user data in database
- **Test:** Update profile, verify changes saved
- **Deliverable:** Profile update functionality

### Phase 13D: Password Change Form (1 session)
**Single Focus:** Separate password change functionality
- Create `change-password.php` with current/new password fields
- Include password strength validation
- **Test:** Password change form displays
- **Deliverable:** Password change form

### Phase 13E: Password Change Processing (1 session)
**Single Focus:** Process password changes
- Verify current password before updating
- Hash new password and update database
- **Test:** Change password, verify login with new password
- **Deliverable:** Password change functionality

### Phase 13F: Basic Notification Display (1 session)
**Single Focus:** Add simple notification display to profile
- Create `notifications.php` to list user notifications
- Show unread notifications with mark-as-read functionality
- Basic table layout with notification details
- **Test:** View notifications page, mark notifications as read
- **Deliverable:** Basic notification viewing system

## NAVIGATION AND POLISH

### Phase 14A: Navigation Links Integration (1 session)
**Single Focus:** Add working links to navigation
- Update header.php navigation with actual page links
- Add role-based menu items (student/teacher/manager)
- **Test:** Navigate through all main pages via menu
- **Deliverable:** Working navigation menu

### Phase 14B: Active Navigation Highlighting (1 session)
**Single Focus:** Highlight current page in navigation
- Add PHP logic to highlight active page
- Use Bootstrap active classes
- **Test:** Navigate pages, verify active highlighting
- **Deliverable:** Active navigation highlighting

### Phase 14C: Error Pages Creation (1 session)
**Single Focus:** Create standard error pages
- Create `404.php` for page not found
- Create `403.php` for access denied
- Basic error page styling with Bootstrap
- **Test:** Access non-existent page, verify 404 displays
- **Deliverable:** Error pages

### Phase 14D: Session Timeout Handling (1 session)
**Single Focus:** Implement session timeout
- Add session timeout check to auth.php
- Redirect to login with timeout message
- **Test:** Wait for session timeout, verify redirect
- **Deliverable:** Session timeout handling

### Phase 14E: Form Validation Enhancement (1 session)
**Single Focus:** Add consistent form validation across site
- Enhance existing forms with JavaScript validation
- Add Bootstrap validation styling
- **Test:** Test form validation on key forms
- **Deliverable:** Enhanced form validation

### Phase 14F: Success/Error Message System (1 session)
**Single Focus:** Implement consistent messaging system
- Create message display system for success/error feedback
- Add to all forms and operations
- **Test:** Perform various operations, verify appropriate messages
- **Deliverable:** Consistent messaging system

### Phase 14G: Mobile Responsiveness Check (1 session)
**Single Focus:** Verify and fix mobile display issues
- Test all pages on mobile viewport
- Fix any responsive issues found
- **Test:** Browse entire site on mobile, verify functionality
- **Deliverable:** Mobile-responsive site

### Phase 14H: Contact Page (1 session)
**Single Focus:** Create simple contact page
- Create `contact.php` with contact form
- Include platform information and support details
- **Test:** Contact form displays and submits
- **Deliverable:** Contact page

### Phase 14I: Premium Expiry Check (1 session)
**Single Focus:** Add premium expiry validation
- Update isPremium() function to check premium_expires_at
- Add cron job or login check to update expired premium status
- **Test:** Set past expiry date, verify premium access removed
- **Deliverable:** Premium expiry system

### Phase 14J: System Settings Management (1 session)
**Single Focus:** Create basic system settings interface
- Create `manager/settings.php` to manage system_settings table
- Allow editing of basic settings like contact info, site name
- Simple key-value editing interface
- **Test:** Update settings, verify database changes
- **Deliverable:** System settings management

### Phase 14K: Final Security Review (1 session)
**Single Focus:** Security hardening pass
- Review all forms for CSRF protection
- Check file upload security
- Verify all database queries use prepared statements
- **Test:** Security testing checklist
- **Deliverable:** Security-hardened platform

## Success Criteria:
- **Single Focus:** Each phase has only ONE main objective
- **Atomic:** Each phase is completely independent
- **Testable:** Clear, specific testing steps for immediate validation
- **Concrete:** Exact files and functions specified, zero ambiguity
- **Progressive:** Linear building with no complex dependencies
- **Granular:** Tasks broken down to minimum possible complexity
- **File-Focused:** Maximum 2-3 files modified per phase
- **Error-Proof:** Almost impossible to make mistakes with clear instructions