# Testing Guide for Julia Center Phases 8A-8I

## Overview
This guide provides step-by-step testing procedures for all functionalities implemented in phases 8A through 8I of the Julia Center e-learning platform.

## Prerequisites

### 1. Database Setup
Before testing, ensure the following database tables exist:
- `quizzes` - Stores quiz information
- `quiz_questions` - Stores individual quiz questions
- `quiz_attempts` - Stores student quiz results

**To create tables:** Execute `quiz_schema.sql` in your MySQL database.

### 2. Required User Accounts
You'll need test accounts with the following roles:
- **Teacher account** (role = 'teacher')
- **Student account** (role = 'student')
- **Manager account** (role = 'manager')

### 3. Sample Data Required
- At least one subject assigned to the teacher
- At least one module in that subject
- At least one lesson in that module

## Phase-by-Phase Testing

---

## Phase 8A: Teacher Subject Assignment Listing

### Functionality
Display subjects assigned to a teacher.

### Test Steps
1. **Login as Teacher**
   - Navigate to: `http://localhost/julia-center/login.php`
   - Login with teacher credentials

2. **Access My Subjects**
   - Click "Mes Matières" from dashboard
   - Or navigate to: `teacher/my-subjects.php`

3. **Verify Display**
   - ✅ Check subjects are displayed with correct grades
   - ✅ Verify subject cards show proper information
   - ✅ Test "Voir Modules" buttons work
   - ✅ Confirm navigation breadcrumbs are correct

### Expected Results
- Teacher sees only assigned subjects
- Each subject shows: name, grade, number of modules
- Navigation works correctly
- No unauthorized subjects are visible

---

## Phase 8B: Module Listing Within Subjects

### Functionality
Display modules within a specific subject for teachers.

### Test Steps
1. **Access Module Listing**
   - From "My Subjects", click "Voir Modules" on any subject
   - Or navigate to: `teacher/modules.php?subject_id=X`

2. **Verify Module Display**
   - ✅ Modules are listed in correct order
   - ✅ Each module shows lessons count
   - ✅ "Add Lesson" buttons work
   - ✅ Subject information is displayed correctly

3. **Test Error Handling**
   - Try invalid subject ID: `teacher/modules.php?subject_id=999`
   - ✅ Should show "Matière non trouvée" error

### Expected Results
- Modules display in order_num sequence
- Lesson counts are accurate
- Teacher can only see their assigned subject modules
- Error handling works for invalid/unauthorized subjects

---

## Phase 8C: Teacher Lesson Creation

### Functionality
Allow teachers to create new lessons with video URLs and/or PDF uploads.

### Test Steps
1. **Access Lesson Creation**
   - From modules page, click "Nouvelle Leçon"
   - Or navigate to: `teacher/add-lesson.php`

2. **Test Form Validation**
   - ✅ Try submitting empty form (should fail)
   - ✅ Submit with only title (should fail - needs video OR PDF)
   - ✅ Test title character limit (max 255)

3. **Test Video Lesson Creation**
   - Fill in lesson title: "Test Video Lesson"
   - Select module from dropdown
   - Add YouTube URL: `https://youtube.com/watch?v=dQw4w9WgXcQ`
   - Add description (optional)
   - ✅ Submit and verify success

4. **Test PDF Lesson Creation**
   - Fill in lesson title: "Test PDF Lesson"
   - Select module from dropdown
   - Upload PDF file (test with valid PDF)
   - ✅ Submit and verify success

5. **Test Combined Lesson**
   - Fill in lesson title: "Test Combined Lesson"
   - Add both YouTube URL AND PDF file
   - ✅ Submit and verify both are saved

6. **Test File Upload Security**
   - Try uploading non-PDF file
   - ✅ Should be rejected with error message

### Expected Results
- Only teachers can access the form
- Form validation works correctly
- Files upload to `uploads/lessons/` directory
- Lessons appear in teacher's lesson list
- Order numbers are assigned automatically

---

## Phase 8D: Teacher Lessons Listing

### Functionality
Display all lessons created by the current teacher.

### Test Steps
1. **Access Lessons List**
   - Navigate to: `teacher/my-lessons.php`
   - Or click "Mes Leçons" from dashboard

2. **Verify Lesson Display**
   - ✅ Lessons grouped by subject and module
   - ✅ Lesson order numbers displayed correctly
   - ✅ Content badges show (Video/PDF)
   - ✅ Quiz status displayed correctly
   - ✅ Creation dates shown

3. **Test Action Buttons**
   - ✅ "Edit Lesson" button works
   - ✅ "Create Quiz" button works (for lessons without quiz)
   - ✅ "Edit Quiz" button works (for lessons with quiz)
   - ✅ "Delete Lesson" confirmation works

4. **Test Statistics**
   - ✅ Subject count is accurate
   - ✅ Module count is accurate  
   - ✅ Lesson count is accurate
   - ✅ Quiz count is accurate

### Expected Results
- Only teacher's own lessons are visible
- Grouping by subject/module works correctly
- Action buttons lead to correct pages
- Statistics match actual data

---

## Phase 8E: Lesson Edit Form

### Functionality
Allow teachers to modify existing lessons.

### Test Steps
1. **Access Lesson Edit**
   - From lessons list, click edit button on any lesson
   - URL should be: `teacher/edit-lesson.php?id=X`

2. **Verify Form Population**
   - ✅ All existing data is pre-filled
   - ✅ Current PDF file is shown (if exists)
   - ✅ Module dropdown shows correct selection

3. **Test Modifications**
   - Change lesson title
   - Modify video URL
   - Replace PDF file
   - Update description
   - ✅ Submit and verify changes saved

4. **Test Authorization**
   - Try editing another teacher's lesson
   - ✅ Should show "unauthorized" error

### Expected Results
- Only lesson owner can edit
- Form shows current values
- Changes save correctly
- File replacements work properly

---

## Phase 8F: Lesson Deletion

### Functionality
Allow teachers to delete their lessons with confirmation.

### Test Steps
1. **Access Deletion**
   - From lessons list, click delete button
   - Should go to: `teacher/delete-lesson.php?id=X`

2. **Test Confirmation Page**
   - ✅ Lesson details are displayed
   - ✅ Warning message is clear
   - ✅ "Confirm Delete" and "Cancel" buttons work

3. **Test Deletion Process**
   - Confirm deletion
   - ✅ Lesson removed from database
   - ✅ Associated files deleted
   - ✅ Quiz and questions removed (if any)
   - ✅ Redirected to lessons list

4. **Test Authorization**
   - Try deleting another teacher's lesson
   - ✅ Should show "unauthorized" error

### Expected Results
- Only lesson owner can delete
- Confirmation step prevents accidents
- All related data is cleaned up
- Files are removed from server

---

## Phase 8G: Quiz Creation Form

### Functionality
Allow teachers to create quizzes for their lessons.

### Test Steps
1. **Access Quiz Creation**
   - From lessons list, click "Create Quiz" button
   - URL should be: `teacher/add-quiz.php?lesson_id=X`

2. **Test Form Interface**
   - ✅ Quiz title pre-filled with lesson title
   - ✅ Lesson information displayed correctly
   - ✅ "Add MCQ" button works
   - ✅ "Add True/False" button works

3. **Test MCQ Questions**
   - Click "Add MCQ"
   - ✅ Question form appears with 4 option fields
   - ✅ Fill in question text and options A, B
   - ✅ Select correct answer
   - ✅ Add explanation (optional)

4. **Test True/False Questions**
   - Click "Add True/False"
   - ✅ Question form appears with Vrai/Faux options
   - ✅ Fill in statement
   - ✅ Select correct answer (True/False)
   - ✅ Add explanation (optional)

5. **Test Form Validation**
   - Try submitting without questions
   - ✅ Should show error message
   - Try submitting with empty question text
   - ✅ Should highlight invalid fields

6. **Test Preview Function**
   - Click "Aperçu" button
   - ✅ Modal shows quiz preview
   - ✅ Questions display correctly

7. **Test Quiz Creation**
   - Create quiz with mix of MCQ and True/False questions
   - ✅ Submit form
   - ✅ Success message appears
   - ✅ Quiz appears in lessons list

### Expected Results
- Form works for all question types
- Validation prevents invalid submissions
- Preview shows accurate representation
- Quiz saves correctly to database

---

## Phase 8H: Quiz Processing

### Functionality
Process and store quiz data from the creation form.

### Test Steps
1. **Create Complete Quiz**
   - Use the quiz creation form
   - Add multiple questions of different types
   - ✅ Submit and verify all data is saved

2. **Verify Database Storage**
   - Check `quizzes` table for new record
   - Check `quiz_questions` table for all questions
   - ✅ Verify all fields saved correctly
   - ✅ Question order preserved

3. **Test Question Relationships**
   - ✅ All questions linked to correct quiz_id
   - ✅ Correct answers stored properly
   - ✅ Optional fields handled correctly

4. **Test Error Handling**
   - Submit malformed data
   - ✅ Database errors handled gracefully
   - ✅ User sees meaningful error messages

### Expected Results
- All quiz data persists correctly
- Database relationships maintained
- Error handling prevents data corruption
- Success feedback provided to user

---

## Phase 8I: Student Quiz Interface

### Functionality
Allow students to take quizzes and record their scores.

### Test Steps
1. **Access Quiz as Student**
   - Login as student
   - Navigate to: `take-quiz.php?quiz_id=X`

2. **Verify Quiz Display**
   - ✅ Quiz title and lesson info shown
   - ✅ Instructions displayed
   - ✅ Questions appear in correct order
   - ✅ Options display properly for each question type

3. **Test Quiz Taking**
   - Answer all questions
   - ✅ Radio buttons work correctly
   - ✅ Progress tracking works
   - ✅ "Review Answers" button works

4. **Test Submission**
   - Click "Submit Quiz"
   - ✅ Confirmation dialog appears
   - ✅ Submit and verify score calculation
   - ✅ Results page displays correctly

5. **Test Score Display**
   - ✅ Percentage calculated correctly
   - ✅ Number of correct answers shown
   - ✅ Performance feedback appropriate
   - ✅ Completion time recorded

6. **Test Retake Prevention**
   - Try accessing same quiz again
   - ✅ Should show previous results
   - ✅ Cannot retake quiz

7. **Test Database Recording**
   - Check `quiz_attempts` table
   - ✅ Score and metadata saved correctly

### Expected Results
- Quiz interface is user-friendly
- Score calculation is accurate
- One attempt per student enforced
- Results persist correctly

---

## Integration Testing

### End-to-End Workflow Testing

1. **Complete Teacher Workflow**
   - Login as teacher
   - Create a subject assignment (if needed)
   - Create a module
   - Create a lesson with content
   - Create a quiz for the lesson
   - Edit the quiz
   - Verify everything displays correctly

2. **Complete Student Workflow**
   - Login as student
   - Find the lesson
   - Take the quiz
   - Review results
   - Verify cannot retake

3. **Cross-User Testing**
   - Teacher A creates content
   - Teacher B should not see/edit Teacher A's content
   - Student takes quizzes from multiple teachers
   - Manager can view all content (if applicable)

---

## Common Issues and Fixes

### Issue: "Quiz creation button not working"
**Fixed:** The issue was that `edit-quiz.php` file was missing. This file has been created to handle quiz editing functionality.

### Issue: Database errors
**Solution:** 
1. Ensure `quiz_schema.sql` has been executed
2. Check database connection in `config.php`
3. Verify user permissions

### Issue: File upload failures
**Solution:**
1. Check `uploads/lessons/` directory exists and is writable
2. Verify PHP upload settings in `php.ini`
3. Check file size limits

### Issue: Permission errors
**Solution:**
1. Verify user authentication is working
2. Check role assignments in database
3. Ensure subject assignments exist for teachers

---

## Database Verification Queries

Use these SQL queries to verify data integrity:

```sql
-- Check quiz creation
SELECT q.*, l.title as lesson_title 
FROM quizzes q 
JOIN lessons l ON q.lesson_id = l.id 
ORDER BY q.created_at DESC;

-- Check quiz questions
SELECT qq.*, q.title as quiz_title 
FROM quiz_questions qq 
JOIN quizzes q ON qq.quiz_id = q.id 
ORDER BY qq.quiz_id, qq.order_num;

-- Check student attempts
SELECT qa.*, u.username, q.title as quiz_title 
FROM quiz_attempts qa 
JOIN users u ON qa.user_id = u.id 
JOIN quizzes q ON qa.quiz_id = q.id 
ORDER BY qa.completed_at DESC;

-- Check teacher assignments
SELECT ts.*, u.username, s.name as subject_name, g.name as grade_name
FROM teacher_subjects ts
JOIN users u ON ts.teacher_id = u.id
JOIN subjects s ON ts.subject_id = s.id
JOIN grades g ON s.grade_id = g.id;
```

---

## Performance Testing

### Load Testing
1. Create multiple teachers with many lessons
2. Create many students taking quizzes simultaneously
3. Verify page load times remain acceptable
4. Test with large PDF uploads

### Browser Testing
- Test in Chrome, Firefox, Safari, Edge
- Verify mobile responsiveness
- Test JavaScript functionality across browsers

---

## Security Testing

### Authentication Testing
1. Try accessing teacher pages as student
2. Try accessing other teachers' content
3. Verify logout functionality
4. Test session timeout

### Input Validation Testing
1. Try SQL injection in form fields
2. Test XSS prevention in quiz content
3. Verify file upload restrictions
4. Test CSRF protection

---

## Final Verification Checklist

Before considering phases 8A-8I complete, verify:

- [ ] All teacher functionality works as expected
- [ ] Student quiz taking process is smooth
- [ ] Database integrity is maintained
- [ ] File uploads/downloads work correctly
- [ ] Error handling provides helpful messages
- [ ] Security measures are in place
- [ ] Performance is acceptable
- [ ] All user roles have appropriate access
- [ ] Cross-browser compatibility confirmed
- [ ] Mobile device functionality tested

---

## Conclusion

This testing guide covers all aspects of the quiz management system implemented in phases 8A through 8I. Follow each section methodically to ensure the system works correctly before moving to subsequent phases.

For any issues encountered during testing, refer to the error logs in the `logs/` directory and the troubleshooting section above.
