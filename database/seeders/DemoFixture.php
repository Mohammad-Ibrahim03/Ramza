<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;

final class DemoFixture
{
    public const PROJECT_COUNT = 142;

    public const TALENT = [
        ['mohammed', 'Mohammed Al-Khatib', 'Amman', 'Logo Design', 'Qahwa House', 'coffee', 'Brand identity and packaging for an independent coffee roaster.'],
        ['lina', 'Lina Haddad', 'Irbid', 'Interior Design', 'The Olive Room', 'interior', 'A restaurant concept with limestone arches, native greenery and warm lighting.'],
        ['yasmeen', 'Yasmeen Saleh', 'Amman', 'Video Editing', 'Light over Wadi Rum', 'cinema', 'A tourism teaser built around desert landscapes, silence and golden-hour motion.'],
        ['omar', 'Omar Darwish', 'Zarqa', 'Content Writing', 'Jordan on Foot', 'editorial', 'An editorial series about walking routes, local makers and community-owned destinations.'],
        ['raneem', 'Raneem Nassar', 'Salt', 'Brand Identity', 'Bayt Zayt', 'olive', 'A visual system for a small-batch Jordanian olive oil label.'],
        ['laith', 'Laith Haddad', 'Irbid', 'Architectural Rendering', 'Courtyard House', 'architecture', 'Exterior studies for a contemporary home using locally sourced stone.'],
        ['dana', 'Dana Abu Rumman', 'Madaba', 'Logo Design', 'Kettle and Clay', 'coffee', 'Monograms and a retail packaging study for an independent cafe.'],
        ['yousef', 'Yousef Khoury', 'Aqaba', 'Video Editing', 'Southbound', 'cinema', 'A short travel campaign with vertical cuts and clear pacing for social media.'],
        ['salma', 'Salma Qasem', 'Amman', 'Interior Design', 'Juniper Table', 'interior', 'Material and lighting studies for a neighborhood dining space.'],
        ['karim', 'Karim Zaid', 'Jerash', 'Content Writing', 'Field Notes', 'editorial', 'A bilingual editorial direction for a quarterly travel journal.'],
    ];

    public const CLIENTS = [
        ['martin', 'Martin Reyes', 'Reyes General Store', 'US', 'Retail'],
        ['aisha', 'Aisha Khan', 'Northline Coffee', 'GB', 'Hospitality'],
        ['claire', 'Claire Dubois', 'Lampe Studio', 'FR', 'Design'],
        ['james', 'James Chen', 'Atlas Trail Co', 'CA', 'Travel'],
        ['sofia', 'Sofia Laurent', 'Juniper Table', 'AU', 'Hospitality'],
        ['felix', 'Felix Weber', 'Studio Fern', 'DE', 'Architecture'],
        ['hana', 'Hana Mansour', 'Dune Stories', 'AE', 'Media'],
        ['lucas', 'Lucas Romero', 'Hearth Goods', 'ES', 'Retail'],
    ];

    public static function talent(): array
    {
        $talent = self::TALENT;
        $firstNames = ['Nour', 'Jana', 'Samer', 'Ruba', 'Leen', 'Hadi', 'Mira', 'Sami', 'Yara', 'Adam'];
        $families = ['Qasem', 'Nasser', 'Haddad', 'Saleh'];
        foreach ($families as $group => $family) {
            foreach ($firstNames as $index => $firstName) {
                $number = $group * count($firstNames) + $index;
                [, , $city, $service, $work, $image, $description] = self::TALENT[($index + $group) % count(self::TALENT)];
                $talent[] = ['demo-talent-'.($number + 1), "{$firstName} {$family}", $city, $service,
                    $work.' / '.['Launch', 'Studio', 'Editorial', 'Campaign'][$group], $image, $description];
            }
        }

        return $talent;
    }

    public static function clients(): array
    {
        $clients = self::CLIENTS;
        $names = ['Avery Morgan', 'Amira Ellis', 'Jordan Clark', 'Riley Evans', 'Kareem Noor', 'Maya Lin', 'Robin Wells'];
        $brands = ['Marigold', 'Blue Cedar', 'Daybreak', 'Open Field', 'Copper Lane', 'Low Tide', 'Evergreen'];
        foreach (['Coffee', 'Press', 'Design', 'Travel', 'Goods', 'Studio'] as $group => $industry) {
            foreach ($names as $index => $name) {
                $number = $group * count($names) + $index;
                $clients[] = ['demo-client-'.($number + 1), $name, $brands[$index].' '.$industry,
                    ['US', 'CA', 'GB', 'AE', 'AU', 'DE', 'JO'][$index], $industry];
            }
        }

        return $clients;
    }

    public static function id(string $key): string
    {
        return Uuid::uuid5('18c456f7-0f2d-4c03-9dba-38918f505c39', $key)->toString();
    }

    public static function cv(string $slug): string
    {
        return 'demo-history/cvs/'.$slug.'.pdf';
    }

    public static function installPrivateFile(string $source, string $path): string
    {
        $disk = Storage::disk('local');
        if (!$disk->exists($path) && !$disk->put($path, file_get_contents(__DIR__.'/fixtures/'.$source))) {
            throw new \RuntimeException('Could not install demo file '.$path);
        }

        return $path;
    }
}
