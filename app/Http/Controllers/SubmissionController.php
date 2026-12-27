<?php

namespace App\Http\Controllers;

use App\Jobs\StoreSubmission;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    public function welcome(){
        return view('welcome');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'message' => 'required|string|max:1000',
        ]);

        StoreSubmission::dispatch($data);

        return back()->with('success', 'Thank you! Your message has been received.');
    }

    public function submissions(){
        return Submission::latest()->paginate(100);
    }
            

}