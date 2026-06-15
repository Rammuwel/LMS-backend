<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Endrollment;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Razorpay\Api\Api;

class AccountController extends Controller
{
    public function register(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|min:5',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6'
        ]);

        // this is return validation error
        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        //now save user info in database

        $user = new User();

        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'status' => 200,
            'message' => 'User registered successfully'
        ], 200);
    }

    public function login(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ]);


        // this is return validation error
        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {

            $user = User::find(Auth::user()->id);
            $token = $user->createToken('token')->plainTextToken;


            return response()->json([
                'status' => 200,
                'message' => 'User Login successfully',
                'name' => $user->name,
                'id' => Auth::user()->id,
                'token' => $token,
            ], 200);
        } else {
            return response()->json([
                'status' => 401,
                'message' => 'Invalid email/password try again!'
            ], 401);
        }
    }



    public function logout(Request $request)
    {

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 200,
            'message' => 'Logged out successfully'
        ]);
    }



    public function courses(Request $request)
    {

        $courses = Course::where('user_id', $request->user()->id)
            ->withCount('endrollments')
            ->withCount('reviews')
            ->withSum('reviews', 'rating')
            ->orderBy('created_at', 'desc')->get();

        $courses->load('label');

        $courses->map(function ($course) {
            $course->rating =  $course->reviews_sum_rating > 0
                ? number_format($course->reviews_sum_rating / $course->reviews_count, 1) : '0.0';
        });

        return response()->json([
            'status' => 200,
            'courses' => $courses
        ], 200);
    }


    // Step 1: Create the Razorpay Order
    public function initiateEnrollment(Request $request)
    {
        // 1. Validate if course exists and user isn't already enrolled
        $course = Course::findOrFail($request->course_id);
        $isEnrolled = Endrollment::where('user_id', $request->user()->id)
            ->where('course_id', $course->id)->exists();

        if ($isEnrolled) {
            return response()->json(['message' => 'Already enrolled'], 409);
        }

        // 2. Talk to Razorpay to create a secure Order ID
        $api = new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));
        $order = $api->order->create([
            'receipt' => 'course_' . $course->id,
            'amount' => $course->price * 100, // Price in paise (e.g. 500 INR = 50000)
            'currency' => 'INR'
        ]);

        return response()->json([
            'order_id' => $order['id'],
            'amount' => $order['amount'],
            'course_id' => $course->id,
            'email' => $request->user()->email
        ]);
    }

    // Step 2: Verify the Signature and SAVE Enrollment
    public function verifyPayment(Request $request)
    {
        $api = new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));

        try {
            // This ensures the payment was actually successful and not faked
            $attributes = [
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature
            ];
            $api->utility->verifyPaymentSignature($attributes);

            // PAYMENT IS REAL -> Save to database now
            $enrollment = new Endrollment();
            $enrollment->user_id = $request->user()->id;
            $enrollment->course_id = $request->course_id;
            $enrollment->save();

            return response()->json(['status' => 200, 'message' => 'Successfully enrolled!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 400, 'message' => 'Payment verification failed'], 400);
        }
    }



    // public function endrollInCourse(Request $request,)
    // {

    //     $course = Course::where('id', $request->course_id)->first();

    //     if ($course == null) {
    //         return response()->json([
    //             'status' => 404,
    //             'message' => 'Course not found please'
    //         ], 404);
    //     }

    //     $count = Endrollment::where([
    //         'user_id' => $request->user()->id,
    //         'course_id' => $request->course_id
    //     ])->count();


    //     if ($count > 0) {
    //         return response()->json([
    //             'status' => 409,
    //             'message' => 'You have already endrolled in this course'
    //         ], 409);
    //     }

    //     $endrollment = new Endrollment();
    //     $endrollment->user_id = $request->user()->id;
    //     $endrollment->course_id = $request->course_id;
    //     $endrollment->save();

    //     return response()->json([
    //         'status' => 200,
    //         'message' => 'You have successfully endrolled in this course'
    //     ], 200);
    // }


    public function getEndrolledCourse(Request $request)
    {
        $endrolled = Endrollment::where('user_id', $request->user()->id)
            ->with([
                'course' => function ($q) {
                    $q->withCount('reviews');
                    $q->withSum('reviews', 'rating');
                    $q->withCount('endrollments');
                },
                'course.label'
            ])
            ->get();


        $endrolled->map(function ($end) {
            $end->course->rating =  $end->course->reviews_sum_rating > 0
                ? number_format($end->course->reviews_sum_rating / $end->course->reviews_count, 1) : '0.0';
        });

        return response()->json([
            'status' => 200,
            'endrolled' => $endrolled
        ]);
    }
    public function course($id, Request $request)
    {

        $count = Endrollment::where([
            'user_id' => $request->user()->id,
            'course_id' => $id
        ])->count();


        if ($count == 0) {
            return response()->json([
                'status' => 404,
                'message' => 'You can not access this course'
            ]);
        }


        $course =  Course::where('id', $id)
            ->withCount('chapters')
            ->withCount('endrollments')
            ->with([
                'label',
                'language',
                'category',
                'chapters' => function ($query) {
                    $query->withCount(['lessons' => function ($q) {
                        $q->where('status', 1);
                        $q->whereNotNull('video');
                    }]);
                    $query->withSum(['lessons' => function ($q) {
                        $q->where('status', 1);
                        $q->whereNotNull('video');
                    }], 'duration');
                },
                'chapters.lessons' => function ($q) {
                    $q->where('status', 1);
                    $q->whereNotNull('video');
                },
                'outcomes',
                'requirements'
            ])
            ->first();

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => 'Course not found'
            ]);
        }


        // if no activity then saveactivity and show first lesson of first chapter

        $activityCount = Activity::where([
            'user_id' => $request->user()->id,
            'course_id' => $id
        ])
            ->where('is_last_watched', 'yes')
            ->count();

        $activeLesson = collect();

        if ($activityCount == 0) {

            $chapter = Chapter::where('course_id', $id)
                ->orderBy('short_order', 'ASC')
                ->first();
            $lesson =  Lesson::where('chapter_id', $chapter->id)
                ->where('status', 1)
                ->whereNotNull('video')
                ->orderBy('short_order')
                ->first();

            $activity = new Activity();

            $activity->user_id = $request->user()->id;
            $activity->course_id = $id;
            $activity->chapter_id = $chapter->id;
            $activity->lesson_id = $lesson->id;
            $activity->is_last_watched = 'yes';
            $activity->save();

            $activeLesson = $lesson;
        } else {

            $activity = Activity::where([
                'user_id' => $request->user()->id,
                'course_id' => $id,
                'is_last_watched' => 'yes'
            ])->first();

            $lesson =  Lesson::where('id', $activity->lesson_id)
                ->first();

            $activeLesson = $lesson;
        }


        // fet completed lesson
        $completedLesson = Activity::where([
            'user_id' => $request->user()->id,
            'course_id' => $id,
            'is_completed' => 'yes'
        ])
            ->pluck('lesson_id')
            ->toArray();


        $total_duration = $course->chapters->sum('lessons_sum_duration');
        $total_lessons = $course->chapters->sum('lessons_count');

        $course->total_duration = $total_duration;
        $course->total_lessons  = $total_lessons;



        return response()->json([
            'status' =>  200,
            'course' => $course,
            'activeLesson' => $activeLesson,
            'completedLesson' => $completedLesson
        ]);
    }


    public function saveUserActivity(Request $request)
    {
        Activity::where([
            'user_id' => $request->user()->id,
            'course_id' => $request->course_id,
        ])->update(['is_last_watched' => 'no']);

        Activity::updateOrInsert(
            [
                'user_id' => $request->user()->id,
                'course_id' => $request->course_id,
                'chapter_id' => $request->chapter_id,
                'lesson_id' => $request->lesson_id
            ],
            [
                'is_last_watched' => 'yes',

            ]
        );

        return response()->json([
            'status' => 200,
            'message' => 'activity saved'
        ], 200);
    }


    public function markAsComplete(Request $request)
    {
        Activity::where(
            [
                'user_id' => $request->user()->id,
                'course_id' => $request->course_id,
                'chapter_id' => $request->chapter_id,
                'lesson_id' => $request->lesson_id
            ]
        )->update([
            'is_completed' => 'yes'
        ]);

        return response()->json([
            'status' => 200,
            'message' => 'Lesson mark as a complete successfully'
        ], 200);
    }


    function reviewAndRating(Request $request)
    {

        $course = Course::find($request->course_id);

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => 'Course not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'course_id' => 'required',
            'rating' => 'required',
            'comment' => 'required',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => 404,
                'message' => 'Please give the rating and review'
            ], 404);
        }

        $rated = Review::where([
            'user_id' => $request->user()->id,
            'course_id' => $request->course_id,
            'rating' => $request->rating,
        ])->count();

        if ($rated != 0) {
            return response()->json([
                'status' => 404,
                'message' => 'You are already rated in this course.'
            ], 404);
        }

        Review::create([
            'user_id' => $request->user()->id,
            'course_id' => $request->course_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'status' => 1,
        ]);

        return response()->json([
            'status' => 200,
            'message' => 'You have successfully submit rating and review.'
        ], 200);
    }


    public function getDashboardData(Request $request)
    {
        //total course
        $totalCourse = Course::where('user_id', $request->user()->id)
            ->where('status', 1)
            ->count();


        $courses = Course::where('user_id', $request->user()->id)
            ->where('status', 1)
            ->withCount('endrollments')
            ->get();

        $totalEndrolled = $courses->sum('endrollments_count');


        $totalSale = $courses->sum(function ($course) {
            return $course->endrollments_count * (float) ($course->price ?? 0);
        });

        $data =  [
            'totalSale' => $totalSale,
            'totalEndrolled' => $totalEndrolled,
            'totalCourse' => $totalCourse,
        ];

        return response()->json([
            'status' =>  200,
            'data' => $data
        ], 200);
    }


    public function getUser(Request $request)
    {

        $user = User::find($request->user()->id);

        if ($user == null) {
            return response()->json([
                'status' =>  404,
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'status' =>  200,
            'user' => $user
        ], 200);
    }

    public function updateUser(Request $request)
    {

        $user = User::find($request->user()->id);

        if ($user == null) {
            return response()->json([
                'status' =>  404,
                'message' => 'User not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name'  => 'required|min:5',
            'email' => 'required|email|unique:users,email,' . $request->user()->id
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' =>  401,
                'errors' => $validator->errors()
            ], 401);
        }


        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();

        return response()->json([
            'status' =>  200,
            'message' => 'User profile updated successfully'
        ], 200);
    }


    public function updateUserPassword(Request $request)
    {

        $user = User::find($request->user()->id);

        if ($user == null) {
            return response()->json([
                'status' =>  404,
                'message' => 'User not found'
            ], 404);
        }


        $validator = Validator::make($request->all(), [
            'old_password'  => 'required',
            'new_password' => 'required|min:6'
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' =>  401,
                'errors' => $validator->errors()
            ], 401);
        }



        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json([
                'status' =>  401,
                'errors' => ['old_password' => ['old password does matched']]
            ], 401);
        }


        $user->password = Hash::make($request->new_password);
        $user->save();


        return response()->json([
            'status' =>  200,
            'message' => 'Password profile updated successfully'
        ], 200);
    }
}
