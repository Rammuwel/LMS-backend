<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Requirement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class RequirmentsController extends Controller
{
    //
     public function index(Request $request)
    {
        //return all requirements for speciefic course
        $requirements = Requirement::where('course_id', $request->course_id)->orderBy('short_order')->get();

        return response()->json([
            'status' => 200,
            'requirements' => $requirements,
        ], 200);
    }

    public function store(Request $request)
    {
        //store requirements for speciefic course
        $validator = Validator::make($request->all(), [
            'text' => 'required|min:5',
            'course_id' => 'required',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }


        $requirement = new Requirement();

        $requirement->text = $request->text;
        $requirement->course_id = $request->course_id;
        $requirement->short_order = 1000;
        $requirement->save();

        return response()->json([
            'status' => 200,
            'requirement' => $requirement,
            'message' => "Requirement has been created successsfully"
        ], 200);
    }

    public function update($id, Request $request)
    {
        //store outcome for speciefic course

        $requirement = Requirement::find($id);

        if ($requirement == null) {
            return response()->json([
                'status' => 404,
                'message' => "Requirement not found"
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'text' => 'required|min:5',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'errors' => $validator->errors()
            ], 400);
        }

        $requirement->text = $request->text;
        $requirement->short_order = 1000;
        $requirement->save();

        return response()->json([
            'status' => 200,
            'requirement' => $requirement,
            'message' => "Requirement has been updated successfully"
        ], 200);
    }


    public function destroy(Response $response, $id)
    {
        $requirement = Requirement::find($id);

        if ($requirement == null) {
            return response()->json([
                'status' => 404,
                'message' => "Requirement not found"
            ], 404);
        }

        $requirement->delete();

        return response()->json([
            'status' => 200,
            'message' => "requirement has been deleted successfully"
        ], 200);
    }


    public function shortOrder(Request $request)
    {
        if (!empty($request->requirements)) {
            foreach ($request->requirements as $key => $requirement) {
                Requirement::where('id', $requirement['id'])->update(['short_order' => $key]);
            }
        }


        return response()->json([
            'status' => 200,
            'message' => "Order has been updated successfully"
        ], 200);

    }


  
}
