<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileImages
{
    public const RULES = [
        'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072|dimensions:max_width=2500,max_height=2500',
        'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=3200,max_height=2500',
    ];

    public const REMOVAL_RULES = [
        'remove_avatar' => 'sometimes|accepted|prohibits:avatar',
        'remove_cover' => 'sometimes|accepted|prohibits:cover',
    ];

    public function __construct(private UploadScanner $scanner) {}

    public function save(User $user, array $data): void
    {
        $images = array_filter(array_intersect_key($data, self::RULES));
        abort_if((isset($images['cover']) || isset($data['remove_cover'])) && !in_array($user->role, ['client', 'freelancer'], true), 403);

        foreach ($images as $image) {
            $this->scanner->check($image);
        }
        foreach ($images as $field => $image) {
            $directory = $field === 'avatar' ? 'account-avatars' : 'account-covers';
            if (!$image->storeAs($directory, $user->id, 'local')) {
                throw ValidationException::withMessages([$field => 'The image could not be saved.']);
            }
        }
        if (isset($images['avatar'])) {
            $prefs = \App\Support\DisplayPreferences::read($user);
            if (isset($prefs['use_initials'])) {
                unset($prefs['use_initials']);
                \App\Support\DisplayPreferences::save($user, $prefs);
            }
        }
        foreach (['avatar'=>'account-avatars', 'cover'=>'account-covers'] as $field => $directory) {
            if (isset($data['remove_'.$field]) && !Storage::disk('local')->delete($directory.'/'.$user->id)) {
                throw ValidationException::withMessages([$field => 'The image could not be removed.']);
            }
        }
    }
}
