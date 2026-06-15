<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Outcome;
use Illuminate\Http\Request;
use Illuminate\Queue\RedisQueue;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class OutcomeController extends Controller
{
    //

    public function index(Request $request)
    {
        //return all outcome for speciefic course
        $outcomes = Outcome::where('course_id', $request->course_id)->orderBy('short_order')->get();

        return response()->json([
            'status' => 200,
            'outcomes' => $outcomes,
        ], 200);
    }

    public function store(Request $request)
    {

        //store outcome for speciefic course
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


        $outcome = new Outcome();

        $outcome->text = $request->text;
        $outcome->course_id = $request->course_id;
        $outcome->short_order = 1000;
        $outcome->save();

        return response()->json([
            'status' => 200,
            'outcome' => $outcome,
            'message' => "Outcome has been created successsfully"
        ], 200);
    }

    public function update($id, Request $request)
    {
        //store outcome for speciefic course

        $outcome = Outcome::find($id);

        if ($outcome == null) {
            return response()->json([
                'status' => 404,
                'message' => "Out come not found"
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

        $outcome->text = $request->text;
        $outcome->short_order = 1000;
        $outcome->save();

        return response()->json([
            'status' => 200,
            'outcome' => $outcome,
            'message' => "Outcome has been updated successfully"
        ], 200);
    }


    public function destroy(Response $response, $id)
    {
        $outcome = Outcome::find($id);

        if ($outcome == null) {
            return response()->json([
                'status' => 404,
                'message' => "Out come not found"
            ], 404);
        }

        $outcome->delete();

        return response()->json([
            'status' => 200,
            'message' => "Outcome has been deleted successfully"
        ], 200);
    }



    public function shortOrder(Request $request)
    {
       
        if (!empty($request->outcomes)) {
            foreach ($request->outcomes as $key => $outcome) {
                Outcome::where('id', $outcome['id'])->update(['short_order' => $key]);
            }
        }

        return response()->json([
            'status' => 200,
            'message' => "Order has been updated successfully"
        ], 200);
    }
}
