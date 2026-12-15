<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class CreativeServicesSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'design'=>['Brand Identity'=>280,'Packaging Design'=>180,'Social Media Design'=>90,'Poster Design'=>80,'Typography'=>120],
            'art'=>['Digital Illustration'=>120,'Character Design'=>150,'Arabic Calligraphy'=>95,'Comic Art'=>140,'Concept Art'=>180],
            'architecture'=>['3D Modelling'=>180,'Exterior Design'=>300,'Furniture Design'=>150,'Virtual Tour'=>250],
            'video'=>['Motion Graphics'=>200,'Social Reels'=>90,'Colour Grading'=>120,'Visual Effects'=>250,'Commercial Production'=>450],
            'writing'=>['Copywriting'=>80,'Scriptwriting'=>120,'Translation'=>60,'Editing and Proofreading'=>50],
            'photography'=>['Product Photography'=>140,'Portrait Photography'=>120,'Photo Retouching'=>50,'Event Photography'=>250],
            'audio'=>['Voice Over'=>80,'Podcast Editing'=>100,'Sound Design'=>140,'Audio Mixing'=>120],
            'digital'=>['UI/UX Design'=>250,'Mobile App Design'=>300,'Website Design'=>300,'Interactive Prototyping'=>180,'Design Systems'=>400],
        ];
        foreach ($groups as $category=>$offers) {
            foreach ($offers as $name=>$usd) {
                Service::firstOrCreate(['name'=>$name],['category'=>$category,'min_price_cents'=>$usd*100,'pricing_rules'=>[]]);
            }
        }
    }
}
