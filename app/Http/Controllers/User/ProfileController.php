<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->loadCount(['reviewsReceived', 'listings'])->loadAvg('reviewsReceived', 'rating');

        return view('dashboard.profile', [
            'user' => $user,
            'known' => $user->knownSkills()->wherePivot('status', 'active')->with('category')->get(),
            'wanted' => $user->wantedSkills()->wherePivot('status', 'active')->with('category')->get(),
        ]);
    }

    public function update(ProfileUpdateRequest $request)
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'bio']);

        if ($request->boolean('remove_photo') && $user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $data['profile_photo'] = null;
        }
        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }
            // store() generates a random file name, so user input never controls the path.
            $data['profile_photo'] = $request->file('profile_photo')->store('avatars', 'public');
        }

        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }
}
