# Testing Guide: Lesson Delete & Quiz Creation Fixes

## Overview
This guide helps you test the two major fixes implemented:
1. **Simplified Lesson Delete** - Single-click deletion with confirmation
2. **Fixed Quiz Creation** - Properly working quiz creation system

---

## 🗑️ TESTING: Lesson Delete Functionality

### Prerequisites
- Be logged in as a **Teacher**
- Have at least 1 lesson created in your account

### Test Steps

#### Step 1: Access Lessons List
1. Navigate to **Teacher Dashboard** → **Mes Leçons**
2. URL should be: `teacher/my-lessons.php`
3. ✅ **Verify**: You see a list of your lessons

#### Step 2: Test Delete Button
1. Find any lesson in the table
2. Click the **red trash button** (🗑️) in the Actions column
3. ✅ **Expected**: A confirmation dialog appears saying:
   ```
   Êtes-vous sûr de vouloir supprimer définitivement la leçon "[LESSON_NAME]" ?
   
   Cette action ne peut pas être annulée.
   ```

#### Step 3: Confirm Deletion
1. Click **OK** in the confirmation dialog
2. ✅ **Expected**: 
   - The delete button shows a spinner icon
   - Button becomes disabled
   - After ~1-2 seconds, you see a success alert
   - Page automatically reloads
   - The lesson is **no longer in the list**

#### Step 4: Verify Database Cleanup
1. Check that the lesson is completely removed from:
   - ✅ `lessons` table
   - ✅ Associated `quizzes` table (if it had a quiz)
   - ✅ Associated `quiz_questions` table (if it had a quiz)
   - ✅ PDF file deleted from `uploads/lessons/` folder

#### Test Cancel Deletion
1. Try deleting another lesson
2. Click **Cancel** in the confirmation dialog
3. ✅ **Expected**: Nothing happens, lesson remains

---

## 📝 TESTING: Quiz Creation Functionality

### Prerequisites
- Be logged in as a **Teacher**
- Have at least 1 lesson **without an existing quiz**

### Test Steps

#### Step 1: Access Quiz Creation
1. Go to **Teacher Dashboard** → **Mes Leçons**
2. Find a lesson without a quiz
3. Click **"Créer le quiz"** button
4. ✅ **Expected**: You're redirected to `teacher/add-quiz.php?lesson_id=X`
5. ✅ **Verify**: Page loads correctly with lesson information

#### Step 2: Create a Multiple Choice Question
1. The form should already have 1 MCQ question loaded
2. Fill in the question text: `"Quelle est la capitale de la France ?"`
3. Fill options:
   - **Option A**: `Paris` (select this as correct answer)
   - **Option B**: `Londres`
   - **Option C**: `Berlin`
   - **Option D**: `Madrid`
4. Add explanation: `"Paris est la capitale et la plus grande ville de France."`

#### Step 3: Add a True/False Question
1. Click **"+ Vrai/Faux"** button
2. ✅ **Expected**: A new True/False question appears
3. Fill in the statement: `"La France est en Europe."`
4. Select **"Vraie"** as the correct answer
5. Add explanation: `"La France est effectivement un pays européen."`

#### Step 4: Add Quiz Title
1. In the "Titre du Quiz" field, enter: `"Quiz de Géographie Française"`
2. ✅ **Verify**: Title is properly filled

#### Step 5: Preview Quiz (Optional)
1. Click **"Aperçu"** button
2. ✅ **Expected**: A modal opens showing the quiz preview
3. ✅ **Verify**: Both questions appear correctly
4. Close the modal

#### Step 6: Submit Quiz
1. Click **"Créer le Quiz"** button
2. ✅ **Expected**: 
   - Button shows "Création en cours..." with spinner
   - After ~1-2 seconds, you see a success message:
   ```
   Quiz "Quiz de Géographie Française" créé avec succès avec 2 question(s)!
   ```

#### Step 7: Verify Quiz Was Created
1. Click **"Retour aux leçons"** or navigate to `teacher/my-lessons.php`
2. ✅ **Expected**: The lesson now shows:
   - **"Modifier le quiz"** button (instead of "Créer le quiz")
   - Green checkmark or indicator showing quiz exists

#### Step 8: Verify Database Storage
Check that data was properly saved:

**In `quizzes` table:**
```sql
SELECT * FROM quizzes WHERE lesson_id = [YOUR_LESSON_ID];
```
✅ **Expected**: 1 row with correct title and lesson_id

**In `quiz_questions` table:**
```sql
SELECT * FROM quiz_questions WHERE quiz_id = [YOUR_QUIZ_ID];
```
✅ **Expected**: 2 rows with:
- Question 1: MCQ type with 4 options and correct answer 'a'
- Question 2: true_false type with correct answer 'a'

---

## 🧪 EDGE CASE TESTING

### Quiz Creation Edge Cases

#### Test 1: Empty Quiz Submission
1. Try to submit quiz without any questions
2. ✅ **Expected**: Error message appears

#### Test 2: Incomplete Question
1. Add a question but leave question text empty
2. Try to submit
3. ✅ **Expected**: Question is skipped or error shown

#### Test 3: No Correct Answer Selected
1. Add a question with text but don't select correct answer
2. Try to submit
3. ✅ **Expected**: Question is skipped or error shown

#### Test 4: Duplicate Quiz Creation
1. Try to create quiz for lesson that already has one
2. ✅ **Expected**: Error message saying quiz already exists

### Delete Edge Cases

#### Test 1: Delete Non-Existent Lesson
1. Manually try to access: `teacher/delete-lesson.php` with POST data for non-existent lesson
2. ✅ **Expected**: Error response

#### Test 2: Delete Another Teacher's Lesson
1. Try to delete lesson that belongs to different teacher
2. ✅ **Expected**: Permission denied error

---

## 🚨 ERROR SCENARIOS TO TEST

### Quiz Creation Errors
- ❌ Database connection failure
- ❌ Invalid lesson ID
- ❌ Lesson belongs to different teacher
- ❌ Lesson already has quiz

### Delete Errors
- ❌ Network connection issues during AJAX
- ❌ Invalid lesson ID
- ❌ Permission denied
- ❌ File deletion permissions

---

## ✅ SUCCESS CRITERIA

### Lesson Delete: ✅ PASS if:
1. Single click + confirmation deletes lesson
2. Page updates immediately after deletion
3. Database records completely removed
4. PDF files properly deleted
5. Associated quiz data cleaned up
6. Error handling works for edge cases

### Quiz Creation: ✅ PASS if:
1. Form loads correctly for valid lessons
2. Dynamic question addition/removal works
3. Both MCQ and True/False questions work
4. Form validation prevents invalid submissions
5. Quiz data properly saved to database
6. Success message shows with correct details
7. UI updates to show quiz exists

---

## 🔧 TROUBLESHOOTING

### If Lesson Delete Fails:
1. Check browser console for JavaScript errors
2. Check server error logs for PHP errors
3. Verify file permissions on uploads directory
4. Test database connection

### If Quiz Creation Fails:
1. Check browser console for form submission errors
2. Verify POST data structure in network tab
3. Check database schema matches expected structure
4. Verify teacher permissions for the lesson

### Common Issues:
- **AJAX not working**: Check that fetch API is supported
- **File deletion fails**: Check folder permissions
- **Database errors**: Verify schema and relationships
- **Form validation issues**: Check JavaScript console

---

## 📊 FINAL VERIFICATION

After testing both features:

1. ✅ **Lesson deletion is simple and reliable**
2. ✅ **Quiz creation actually saves data to database**
3. ✅ **No JavaScript console errors**
4. ✅ **No PHP errors in server logs**
5. ✅ **UI feedback is clear and immediate**
6. ✅ **Data integrity maintained**

Both features should now work perfectly without complex workarounds or multiple confirmation steps!

