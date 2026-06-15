<?php

use App\Http\Controllers\front\AccountController;
use App\Http\Controllers\front\ChapersController;
use App\Http\Controllers\front\CourseController;
use App\Http\Controllers\front\HomeController;
use App\Http\Controllers\front\LessonController;
use App\Http\Controllers\front\OutcomeController;
use App\Http\Controllers\front\RequirmentsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/register', [AccountController::class, 'register']);
Route::post('/login', [AccountController::class, 'login']);

// home routes
Route::get('/get-categories', [HomeController::class, 'getCategories']);
Route::get('/get-languages', [HomeController::class, 'getLanguages']);
Route::get('/get-leves', [HomeController::class, 'getLevels']);
Route::get('/get-featured', [HomeController::class, 'getFeaturedCourse']);
Route::get('/get-courses', [HomeController::class, 'getCourses']);
Route::get('/get-course-deatails/{id}', [HomeController::class, 'getCourseDetails']);

Route::group(['middleware' => 'auth:sanctum'], function () {

    //courses
    Route::post('/courses', [CourseController::class, 'store']);
    Route::put('/courses/{id}', [CourseController::class, 'update']);
    Route::get('/courses/meta-data', [CourseController::class, 'metaData']);
    Route::get('/courses/{id}', [CourseController::class, 'show']);
    Route::post('/courses/image-upload/{id}', [CourseController::class, 'saveCoverImage']);
    Route::post('/courses/update-status/{id}', [CourseController::class, 'changeStatus']);
    Route::delete('/courses/delete/{id}', [CourseController::class, 'destroy']);

    //outecome
    Route::get('/outcome', [OutcomeController::class, 'index']);
    Route::post('/outcome', [OutcomeController::class, 'store']);
    Route::put('/outcome/{id}', [OutcomeController::class, 'update']);
    Route::delete('/outcome/{id}', [OutcomeController::class, 'destroy']);
    Route::post('/short-outcomes', [OutcomeController::class, 'shortOrder']);

    //outecome
    Route::get('/requirements', [RequirmentsController::class, 'index']);
    Route::post('/requirements', [RequirmentsController::class, 'store']);
    Route::put('/requirements/{id}', [RequirmentsController::class, 'update']);
    Route::delete('/requirements/{id}', [RequirmentsController::class, 'destroy']);
    Route::post('/short-requirements', [RequirmentsController::class, 'shortOrder']);


    //chapters
    Route::get('/chapters', [ChapersController::class, 'index']);
    Route::post('/chapters', [ChapersController::class, 'store']);
    Route::put('/chapters/{id}', [ChapersController::class, 'update']);
    Route::delete('/chapters/{id}', [ChapersController::class, 'destroy']);
    Route::post('/short-chapters', [ChapersController::class, 'shortOrder']);


    //Lessons
    Route::post('/lessons', [LessonController::class, 'store']);
    Route::put('/lessons/{id}', [LessonController::class, 'update']);
    Route::delete('/lessons/{id}', [LessonController::class, 'destroy']);
    Route::get('/lessons/{id}', [LessonController::class, 'show']);
    Route::post('/lessons/video-upload/{id}', [LessonController::class, 'saveLessonVideo']);
    Route::post('/short-lessons', [LessonController::class, 'shortOrder']);

    //accound
    Route::get('/account/courses', [AccountController::class, 'courses']);
    Route::post('/endroll-in-course', [AccountController::class, 'endrollInCourse']);
    Route::post('/get-indroll-courses', [AccountController::class, 'getEndrolledCourse']);
    Route::get('/get-indroll-course/{id}', [AccountController::class, 'course']);
    Route::post('/save-user-activity', [AccountController::class, 'saveUserActivity']);
    Route::post('/mark-complete-lesson', [AccountController::class, 'markAsComplete']);
    Route::post('/leave-rating-review', [AccountController::class, 'reviewAndRating']);
    Route::get('/get-user', [AccountController::class, 'getUser']);
    Route::post('/update-user-profile', [AccountController::class, 'updateUser']);
    Route::post('/change-user-password', [AccountController::class, 'updateUserPassword']);
    Route::get('/user-logout', [AccountController::class, 'logout']);
    Route::get('/get-dashboard', [AccountController::class, 'getDashboardData']);


    // Route to create the Razorpay Order
    Route::post('/initiate-enrollment', [AccountController::class, 'initiateEnrollment']);
    // Route to verify payment signature and save to database
    Route::post('/verify-payment', [AccountController::class, 'verifyPayment']);
});
