<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

final class DisplayPreferences
{
    public const PRESETS = [
        ['#30209e', '#e13b93'], ['#05335e', '#00a393'], ['#9a123c', '#ec7327'],
        ['#071f75', '#168ae0'], ['#06362b', '#649e18'], ['#4e1373', '#9860ea'],
    ];

    public static function path(User $user): string
    {
        return 'display-preferences/'.$user->getKey().'.json';
    }

    public static function read(User $user): array
    {
        $key = 'display.'.$user->getKey();
        if (! request()->attributes->has($key)) {
            $disk = Storage::disk('local');
            $path = self::path($user);
            request()->attributes->set($key, $disk->exists($path) ? ($disk->json($path) ?? []) : []);
        }

        return request()->attributes->get($key);
    }

    public static function save(User $user, array $settings): void
    {
        abort_unless(Storage::disk('local')->put(self::path($user), json_encode($settings, JSON_THROW_ON_ERROR)), 503);
        request()->attributes->set('display.'.$user->getKey(), $settings);
    }

    public static function gradient(User $user): string
    {
        $prefs = self::read($user);
        $pair = self::PRESETS[$prefs['preset'] ?? 0] ?? self::PRESETS[0];
        if ($user->role === 'freelancer' && ($prefs['preset'] ?? '') === 'custom') {
            $pair = [$prefs['first'], $prefs['second']];
        }

        return self::paint($pair);
    }

    public static function paint(array $pair): string
    {
        return 'background:radial-gradient(circle,#0006,transparent 75%),linear-gradient(130deg,'.implode(',', $pair).');color:white;text-shadow:0 1px 3px #0008';
    }
}
