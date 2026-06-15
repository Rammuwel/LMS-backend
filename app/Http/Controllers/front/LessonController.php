<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

class LessonController extends Controller
{
    //

    public function show(Request $request, $id){

             $lesson = Lesson::find($id);

             if($lesson ==''){

            return response()->json([
                'status' => 404,
                'message' => "Lesson not found"
               ], 404);
             }


               return response()->json([
                'status' => 200,
                'lesson' => $lesson
               ], 200);


    }

    
    public function store(Request $request)
    {

        //store chapters for speciefic course
        $validator = Validator::make($request->all(), [
            'title' => 'required|min:5',
            'chapter_id' => 'required',
            'status' => 'required'
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        $lesson = new Lesson();

        $lesson->title = $request->title;
        $lesson->chapter_id = $request->chapter_id;
        $lesson->status = $request->status;
        $lesson->short_order = 1000;
        $lesson->save();

        return response()->json([
            'status' => 200,
            'lesson' => $lesson,
            'message' => "Lesson has been created successsfully"
        ], 200);
    }
    public function update($id, Request $request)
    {
        $lesson = Lesson::find($id);


        if($lesson == ''){
             return response()->json([
                'status' => 404,
                'errors' => "Lesson not found"
            ], 404);
        }


        //store chapters for speciefic course
        $validator = Validator::make($request->all(), [
            'title' => 'required|min:5',
            'chapter_id' => 'required',
            
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


       

        $lesson->title = $request->title;
        $lesson->chapter_id = $request->chapter_id;
        $lesson->description = $request->description;
        $lesson->status = $request->status;
        $lesson->duration = $request->duration;
        $lesson->is_free_preview = $request->is_free_preview == true? 'yes' : 'no';
        $lesson->save();

        return response()->json([
            'status' => 200,
            'lesson' => $lesson,
            'message' => "Lesson has been updated successsfully"
        ], 200);
    }


     public function destroy(Request $request, $id)
    {
        $lesson = Lesson::find($id);

        if ($lesson == null) {
            return response()->json([
                'status' => 404,
                'message' => "Lesson not found"
            ], 404);
        }

        $lesson->delete();

        return response()->json([
            'status' => 200,
            'lesson' =>  $lesson,
            'message' => "Lesson has been deleted successfully"
        ], 200);
    }

    
    public function saveLessonVideo(Request $request, $id)
    {

        $lesson = Lesson::find($id);

        if ($lesson == null) {
            return response()->json([
                'status' => 404,
                'message' => "Course not found"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'video' => 'required|mimes:mp4',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        if ($lesson->video != '') {
            if (File::exists(public_path('uploads/course/videos/' . $lesson->video))) {
                File::delete(public_path('uploads/course/videos/' . $lesson->video));
            }
        }


        $video = $request->video;

        $ext = $video->getClientOriginalExtension();
        $videoName = strtotime('now') . '-' . $id . '.' . $ext;
        $video->move(public_path('uploads/course/videos'), $videoName);


        $lesson->video = $videoName;
        $lesson->save();

        return response()->json([
            'status' => 200,
            'lesson' => $lesson,
            'message' => 'Lesson uploaded successfully'
        ], 200);
    }

     public function shortOrder(Request $request)
    {
        $chapter_id = '';
       
        if (!empty($request->lessons)) {
            foreach ($request->lessons as $key => $lesson) {
                $chapter_id = $lesson['chapter_id'];
                Lesson::where('id', $lesson['id'])->update(['short_order' => $key]);
            }
        }
         
       
        
       $chapter = Chapter::where('id', $chapter_id)->with('lessons')->first();
        
        return response()->json([
            'status' => 200,
            'chapter' => $chapter,
            'message' => "Lesson has been updated successfully"
        ], 200);
    }
}
