<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Endrollment;
use App\Models\Label;
use App\Models\Language;
use Illuminate\Http\Request;

use function PHPSTORM_META\map;

class HomeController extends Controller
{
    //

    public function getCategories(Request $request)
    {

        $categories = Category::where('status', 1)
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'status' => 200,
            'categories' => $categories
        ], 200);
    }
    public function getLevels(Request $request)
    {

        $levels = Label::where('status', 1)
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'status' => 200,
            'levels' => $levels
        ], 200);
    }
    public function getLanguages(Request $request)
    {

        $languages = Language::where('status', 1)
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'status' => 200,
            'languages' => $languages
        ], 200);
    }
    public function getFeaturedCourse(Request $request)
    {

        $courses = Course::where('is_featured', 'yes')
            ->with('label')
            ->withCount('endrollments')
            ->withCount('reviews')
            ->withSum('reviews', 'rating')
            ->orderBy('created_at')
            ->get();


        $courses->map(function ($course) {
            $course->rating =  $course->reviews_sum_rating > 0
                ? number_format(($course->reviews_sum_rating / $course->reviews_count), 1) : '0.0';
        });

        return response()->json([
            'status' => 200,
            'courses' => $courses
        ], 200);
    }

    public function getCourses(Request $request)
    {
        $courses = Course::where('status', 1)
            ->withCount('endrollments')
            ->withCount('reviews')
            ->withSum('reviews', 'rating');

        // filter keyword
        if (!empty($request->keyword)) {
            $courses = $courses->where('title', 'like', '%' . $request->keyword . '%');
        }

        // filter category
        if (!empty($request->category)) {
            $categoryArr = explode(',', $request->category);
            if (!empty($categoryArr)) {
                $courses = $courses->whereIn('category_id', $categoryArr);
            }
        }
        // filter level
        if (!empty($request->level)) {
            $levelyArr = explode(',', $request->level);
            if (!empty($levelyArr)) {
                $courses = $courses->whereIn('label_id', $levelyArr);
            }
        }

        // filter language
        if (!empty($request->language)) {
            $languageArr = explode(',', $request->language);
            if (!empty($languageArr)) {
                $courses = $courses->whereIn('language_id', $languageArr);
            }
        }
        // filter short
        if (!empty($request->short)) {
            $shortArr = ['asc', 'desc'];
            if (in_array($request->short, $shortArr)) {
                $courses = $courses->orderBy('created_at', $request->short);
            }
        }

        $courses =  $courses->with('label')->get();

        $courses->map(function ($course) {
            $course->rating =  $course->reviews_sum_rating > 0
                ? number_format($course->reviews_sum_rating / $course->reviews_count,1) : '0.0';
        });

        return response()->json([
            'status' => 200,
            'courses' => $courses
        ], 200);
    }

    function getCourseDetails($id, Request $request)
    {

        $course =  Course::where('id', $id)
            ->withCount('chapters')
            ->withCount('endrollments')
            ->withCount('reviews')
            ->withSum('reviews', 'rating')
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
                'requirements',
                'reviews' => function ($q) {
                    $q->where('status', 1);
                },
                'reviews.user'

            ])
            ->first();

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => 'Course not found'
            ]);
        }

        $total_duration = $course->chapters->sum('lessons_sum_duration');
        $total_lessons = $course->chapters->sum('lessons_count');

        $course->total_duration = $total_duration;
        $course->total_lessons  = $total_lessons;

        return response()->json([
            'status' =>  200,
            'course' => $course
        ]);
    }
}
