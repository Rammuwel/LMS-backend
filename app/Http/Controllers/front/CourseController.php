<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Label;
use App\Models\Language;
use App\Models\Lesson;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\ImageManager;
use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver;

class CourseController extends Controller
{
    // to return all courses for specific user
    public function index(Request $request) {}

    // to store course as draft
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'title' => 'required|min:5'
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        $course = new Course();
        $course->title = $request->title;
        $course->user_id = Auth::user()->id;
        $course->status = 0;
        $course->save();


        return response()->json([
            'status' => 200,
            'course' => $course,
            'message' => 'Course has been created successfully'
        ], 200);
    }

    public function metaData(Request $request)
    {

        $languages = Language::all();
        $categories = Category::all();
        $lavels = Label::all();

        return response()->json([
            'status' => 200,
            'languages' => $languages,
            'categories' => $categories,
            'levels' => $lavels
        ], 200);
    }

    public function show(Request $request, $id)
    {

        $course = Course::with('chapters', 'chapters.lessons')->find($id);

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => 'course not found'
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'course' => $course,
        ], 200);
    }



    public function update(Request $request, $id)
    {
        $course = Course::find($id);

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => "Course not found"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|min:5',
            'category' => 'required',
            'language' => 'required',
            'level' => 'required',
            'price' => 'required',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }




        $course->title = $request->title;
        $course->category_id = $request->category;
        $course->language_id = $request->language;
        $course->label_id = $request->level;
        $course->description = $request->description;
        $course->price = $request->price;
        $course->cross_price = $request->crossPrice;
        $course->user_id = Auth::user()->id;
        $course->status = 0;
        $course->save();

        return response()->json([
            'status' => 200,
            'course' => $course,
            'message' => 'Course has been updated successfully'
        ], 200);
    }


    public function saveCoverImage(Request $request, $id)
    {

        $course = Course::find($id);

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => "Course not found"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'image' => 'required|mimes:png,jpg,jpeg',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        if ($course->image != '') {
            if (File::exists(public_path('uploads/course/' . $course->image))) {
                File::delete(public_path('uploads/course/' . $course->image));
            }
            if (File::exists(public_path('uploads/course/small/' . $course->image))) {
                File::delete(public_path('uploads/course/small/' . $course->image));
            }
        }


        $image = $request->image;

        $ext = $image->getClientOriginalExtension();
        $imageName = strtotime('now') . '-' . $id . '.' . $ext;
        $image->move(public_path('uploads/course'), $imageName);

        $manager = new ImageManager(Driver::class);
        $img = $manager->read(public_path('uploads/course/' . $imageName));

        $img->cover(750, 450);
        $img->save(public_path('uploads/course/small/' . $imageName));

        $course->image = $imageName;
        $course->save();

        return response()->json([
            'status' => 200,
            'course' => $course,
            'message' => 'Image uploaded successfully'
        ], 200);
    }


    public function changeStatus($id, Request $request)
    {

        $course = Course::find($id);

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => "Course not found"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        $chapters = Chapter::where('course_id', $id)->count();




        if ($chapters == 0) {

            return response()->json([
                'status' => 409,
                'message' => "Atleast one chapter required to publish course"
            ], 409);
        }


        $lessons = Chapter::where('course_id', $id)
            ->withCount([
                'lessons' => function ($q) {
                    $q->where('status', 1);
                    $q->whereNotNull('video');
                }
            ])->get()->sum('lessons_count');

        if ($lessons == 0) {
            return response()->json([
                'status' => 409,
                'message' => "Atleast one lesson required sould be have video"
            ], 409);
        }





        $course->status = $request->status;
        $course->save();

        $message = $course->status == 1 ? 'Course has been published ' : 'Course has been unpublished ';

        return response()->json([
            'status' => 200,
            'course_status' => $course->status,
            'message' => $message
        ], 200);
    }


    public function destroy($id, Request $request)
    {

        $course = Course::where([
            'id' => $id,
            'user_id' => $request->user()->id
        ])->first();

        if ($course == null) {
            return response()->json([
                'status' => 404,
                'message' => "Course not found"
            ], 404);
        }

        $chapters = Chapter::where('course_id', $course->id)->get();

        if(!empty($chapters)){
            $chapters->map(function ($chapter){
            $lessons = Lesson::where('chapter_id', $chapter->id)->get();
            if(!empty($lessons)){
                $lessons->map(function ($lesson) {
                    if(File::exists(public_path('uploads/course/videos/'.$lesson->video))){
                       File::delete(public_path('uploads/course/videos/'.$lesson->video)); 
                    }
                });
            }
            });
        }

        if(File::exists(public_path('uploads/course/'.$course->id))){
           File::delete(public_path('uploads/course/'.$course->id));
        }

        if(File::exists(public_path('uploads/course/small/'.$course->id))){
           File::delete(public_path('uploads/course/small/'.$course->id));
        }  
        
        
        $course->delete();


        return response()->json([
            'status' => 200,
            'message' => 'Course has deleted successfully'
        ], 200);

    }
}
