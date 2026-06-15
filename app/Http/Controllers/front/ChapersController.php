<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Chapter;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChapersController extends Controller
{
    //
    public function index(Request $request)
    {
        //return all Chapter for speciefic course
        $chapters = Chapter::where('course_id', $request->course_id)->with('lessons')->orderBy('short_order')->get();

        return response()->json([
            'status' => 200,
            'chapters' => $chapters,
        ], 200);
    }

    public function store(Request $request)
    {

        //store chapters for speciefic course
        $validator = Validator::make($request->all(), [
            'title' => 'required|min:5',
            'course_id' => 'required',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        $chapter = new Chapter();

        $chapter->title = $request->title;
        $chapter->course_id = $request->course_id;
        $chapter->short_order = 1000;
        $chapter->save();

        return response()->json([
            'status' => 200,
            'chapter' => $chapter,
            'message' => "Chapter has been created successsfully"
        ], 200);
    }

    public function update($id, Request $request)
    {
        //store chapter for speciefic course

        $chapter = Chapter::find($id);

        if ($chapter == null) {
            return response()->json([
                'status' => 404,
                'message' => "Chapter not found"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|min:5',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }

        $chapter->title = $request->title;
        $chapter->short_order = 1000;
        $chapter->save();

        return response()->json([
            'status' => 200,
            'chapter' => $chapter,
            'message' => "Chapter has been updated successfully"
        ], 200);
    }


    public function destroy(Request $request, $id)
    {
        $chapter = Chapter::find($id);

        if ($chapter == null) {
            return response()->json([
                'status' => 404,
                'message' => "Chapter not found"
            ], 404);
        }

        $chapter->delete();

        return response()->json([
            'status' => 200,
            'chapter' =>  $chapter,
            'message' => "Chapter has been deleted successfully"
        ], 200);
    }



    public function shortOrder(Request $request)
    {
        $course_id = '';


        if (!empty($request->chapters)) {
            foreach ($request->chapters as $key => $chapter) {
                $course_id = $chapter['course_id'];
                Chapter::where('id', $chapter['id'])->update(['short_order' => $key]);
            }
        }

        $chapters = Chapter::where('course_id', $course_id)->with('lessons')->orderBy('short_order')->get();


        return response()->json([
            'status' => 200,
            'chapters' => $chapters,
            'message' => "Chapter has been updated successfully"
        ], 200);
    }
}
