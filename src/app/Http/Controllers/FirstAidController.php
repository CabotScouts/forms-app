<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

use App\Mail\FirstAidValidationSubmitted;
use App\Models\{FirstAidValidation, Upload};

class FirstAidController
{
  public function index(): View
  {
    return view('first-aid.form', ["form" => false]);
  }

  public function submit(Request $request): View|RedirectResponse
  {
    $rules = [
      'name' => ['required', 'max:255'],
      'email' => ['required', 'email', 'max:255'],
      'membership' => ['required', 'numeric', 'gt:0'],
      'uploads' => ['required'],
      'date' => [
        'required',
        'date',
        Rule::date()->beforeOrEqual(today()),
        Rule::date()->after(today()->subYears(3)),
      ],
      'additional' => ['string', 'nullable'],
      'h-captcha-response' => ['required', 'captcha'],
    ];

    $messages = [
      'h-captcha-response' => 'You need to confirm you\'re a human',
    ];

    $names = [
      'name' => 'Volunteers\'s name',
      'email' => 'Volunteer\'s email address',
      'membership' => 'Volunteer\'s membership number',
      'date' => 'course date',
      'additional' => "additional information",
      'uploads' => 'evidence',
    ];

    $validated = Validator::make($request->all(), $rules, $messages, $names)->validate();

    try {
      $uploads = Upload::processUploads($validated["uploads"]);
    } catch (FileUploadError $e) {
      report($e);

      session()->flash('alert', [
        'danger' => 'There was a problem processing your uploaded files, please try re-attaching them and submitting again.'
      ]);

      return redirect()->route('fa.form')->withInput();
    }

    $submission = FirstAidValidation::create($validated);
    $submission->uploads()->saveMany($uploads);
    $submission->send();

    return view('first-aid.post-submission');
  }

  public function view($id): FirstAidValidationSubmitted
  {
    $v = FirstAidValidation::findOrFail($id);
    return new FirstAidValidationSubmitted($v);
  }

  public function mail($id): FirstAidValidationSubmitted
  {
    $v = FirstAidValidation::findOrFail($id);
    return new FirstAidValidationSubmitted($v);
  }

  public function resend($id): RedirectResponse
  {
    $v = FirstAidValidation::findOrFail($id);
    $v->send();

    session()->flash('alert', [
      'success' => 'First Aid validation has been resent.'
    ]);

    return redirect()->route('root');
  }
}
