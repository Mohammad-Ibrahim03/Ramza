<?php

namespace Database\Seeders;

use App\Models\{PortfolioItem,Service,User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;

class PortfolioShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) return;
        $this->call(CreativeServicesSeeder::class);
        $samples = [
            ['demo-talent-22','Content Writing','The second life of a coffee bag','ibrahim-coffee.jpg',[
                ['text','Feature / A field guide to reading a coffee label',"At the shop, you can ask the person behind the counter what to buy. At home, a week later, the bag has to answer a harder question: how do I make that cup again?\n\nOn our first draft, the front of the bag said more about the roaster than the coffee. The name took up half the label. The roast date sat on the bottom seam, where it disappeared as soon as someone rolled the bag shut. We put a full bag on a shelf, opened it every morning for a week and watched what happened to the information.\n\nBy Thursday, the first two lines had folded away. By Sunday, the tasting notes were under the clip. The one detail still visible was a barcode.\n\nSo we moved the roast date down the side and placed a short recipe just above the base. A small mark on the front distinguishes whole beans from ground coffee. You can read it from across the kitchen, before you reach for the grinder.\n\nThe final line was the hardest to write. We had room for either a second tasting note or a place to pencil in the grind setting. We left the space blank.\n\nThe first note a customer wrote there was just a number: 17. To anyone else it meant nothing. To that customer it was the shortest recipe in the shop."],
                ['image','Opening still / Coffee at the counter','coffee.webp'],
                ['text','Newsletter adaptation',"Subject: What did you write on your coffee bag?\nPreview: A blank line, a pencil and a better second cup.\n\nYour grinder has a number for the cup you loved this morning. Write it on the side of the bag before you forget. Next time, start there and change one thing at a time.\n\nSave your brew notes."],
                ['text','Packaging microcopy',"Front / Whole beans. Roasted in small batches.\nSide / Your grinder setting ______\nBase / Start with 15 g of coffee and 250 g of water. Adjust to taste."],
            ]],
            ['demo-talent-10','Sound Design','Blue Hour / Original audio ident','ibrahim-amman.jpg',[
                ['audio','Blue Hour / 23-second original instrumental','audio/blue-hour.wav'],
                ['text','Cue sheet',"00:00  A soft D chord opens under a repeating eight-note figure.\n00:02.5  The upper melody enters as the city lights appear.\n00:10  The harmony returns to the opening phrase, leaving space for the tagline.\n00:20  A single D rings out under the end card.\n\nOriginal synthesized score. Mono PCM WAV, 24 kHz, 16-bit."],
                ['video','Picture reference / separate from the score','ibrahim-amman-reel.webm'],
            ]],
            ['demo-talent-16','Concept Art','The workshop / Visual development','ibrahim-ceramics.jpg',[
                ['text','Art direction','Follow the arc of a hand across wet clay. Build the scene from three silhouettes: the bowl, the forearm and a narrow band of window light. Start in greyscale to check the balance before introducing colour.'],
                ['compare','Value study and colour reference','mono.jpg','ibrahim-ceramics.jpg'],
                ['palette','Clay and shadow','#342A30,#9C6550,#DCAD7E,#F7E8CE'],
            ]],
            ['demo-talent-38','Design Systems','Roast / A digital style guide','coffee.webp',[
                ['text','Product brief','Help a returning customer order their usual bag without having to navigate the entire catalogue. Start the home screen with the last order. Show grind, weight and price before the repeat order button.'],
                ['palette','Interface tokens: ink, action, accent, surface','#291A19,#75482A,#F6BD77,#FFF9F0'],
                ['text','Interaction states',"Default: Order again.\nPending: Show a spinner and block a duplicate submission.\nUnavailable: Preserve the selected grind and suggest a similar roast.\nSuccess: Show an order number only once the server confirms payment."],
                ['pdf','Brand foundations','guide.pdf'],
            ]],
            ['mohammed','Logo Design','Qahwa / A quieter morning','coffee.webp',[
                ['text','The idea','A coffee brand has to read twice: from the other side of the street and from a few centimetres away on a cup. We kept the palette warm and limited the smallest label to three pieces of information: origin, roast and weight.'],
                ['palette','Roast, clay and oat','#38251C,#94543C,#CB9972,#F3E5D6'],
                ['image','Product study','ibrahim-coffee.jpg'],
                ['video','Launch sequence','ibrahim-coffee-reel.webm'],
                ['pdf','Art direction notes','guide.pdf'],
            ]],
            ['demo-talent-24','3D Modelling','Courtyard / Mass and light','architecture.webp',[
                ['text','A house around a void','Three volumes frame an open terrace. A deep roof shades the central glazing, while a low wall protects the entry. Rotate the massing study to see the open side.'],
                ['model','Interactive massing study','courtyard.glb'],
                ['image','Material reference','interior.webp',null,['title'=>'Warm stone, deep plum and olive leaf.','body'=>'Material reference for the interior mood.']],
                ['panorama','360 studio / schematic light study','studio.jpg'],
                ['video','Spatial references','spaces.webm'],
            ]],
            ['demo-talent-22','Copywriting','Field notes / Amman at dusk','editorial.webp',[
                ['text','The hour between shifts',"The bakery turns off its sign just as the first lights appear on the hill. A delivery rider balances a stack of flatbread against his jacket. For a moment the street smells of sesame and hot stone.\n\nWe chose this hour for the opening scene because it belongs to two cities at once. One is folding its chairs and counting the day. The other is putting out glasses of mint tea."],
                ['image','Visual reference','ibrahim-amman.jpg'],
                ['audio','Sound bed / editorial cue','audio/editorial.wav'],
            ]],
            ['demo-talent-10','Sound Design','Small rituals / Sound cues','cinema.webp',[
                ['audio','Opening motif','audio/brand.wav'],['audio','Transition cue','audio/travel.wav'],
                ['video','Motion reference','brand.webm'],
            ]],
            ['demo-talent-27','Photo Retouching','Clay / Editorial colour','ibrahim-ceramics.jpg',[
                ['compare','Monochrome to colour','mono.jpg','ibrahim-ceramics.jpg'],
                ['palette','Studio palette','#3A2824,#8F614D,#D4B393,#FFEBD8'],
                ['video','Behind the wheel','ibrahim-ceramics-reel.webm'],
            ]],
        ];
        foreach ($samples as [$account,$service,$title,$cover,$blocks]) {
            $owner = User::whereEmail($account.'@sanaa.test')->whereRole('freelancer')->first();
            if (!$owner) continue;
            $offer = Service::whereName($service)->where('is_active',true)->first();
            if (!$offer) continue;
            DB::transaction(function () use ($owner,$offer,$title,$cover,$blocks) {
                DB::table('freelancer_services')->insertOrIgnore(['freelancer_id'=>$owner->id,'service_id'=>$offer->id,'price_from_cents'=>$offer->min_price_cents]);
                $item = PortfolioItem::withTrashed()->firstOrCreate(['freelancer_id'=>$owner->id,'title'=>$title],[
                    'media_kind'=>'image','media_url'=>'/demo-media/'.$cover,'is_public'=>true,
                    'service_id'=>$offer->id,'position'=>-10,'description'=>match($title) {
                        'The second life of a coffee bag'=>'A feature, newsletter and packaging copy for a fictional independent roaster. Spec work.',
                        'Blue Hour / Original audio ident'=>'A short original instrumental for an Amman city film. Spec work with a timed cue sheet.',
                        default=>'A RAMZA demonstration project exploring '.strtolower($offer->name).'.',
                    },
                ]);
                if (!$item->wasRecentlyCreated) return;
                $this->sections($item,$blocks);
            });
        }
        $work=PortfolioItem::where('media_url','/demo-media/ibrahim-amman.jpg')->where('is_public',true)->first();
        if ($work && !$work->blocks()->withTrashed()->exists()) {
            DB::transaction(fn()=> $this->sections($work,[
                ['text','Colour direction','Preserve the amber windows and let the surrounding streets fall into cooler blues. The contrast guides the eye through the city without lifting every shadow.'],
                ['palette','Dusk study','#151935,#393766,#A27786,#F1AE6C'],
                ['video','Amman after hours','ibrahim-amman-reel.webm'],
                ['audio','Alternate soundtrack','audio/travel.wav'],
            ]));
        }
    }

    private function sections(PortfolioItem $item,array $blocks): void
    {
        foreach($blocks as $index=>$row) {
            [$type,$caption,$value]=$row;
            $inline=in_array($type,['palette','text'],true);
            $item->blocks()->create(['type'=>$type,'position'=>$index,'content'=>$inline?$value:null,
                'storage_path'=>$inline?null:$this->copy($value),
                'metadata'=>['caption'=>$caption,'notes'=>$row[4] ?? null,'after'=>isset($row[3])?$this->copy($row[3]):null]]);
        }
    }

    private function copy(string $file): string
    {
        $source=public_path('demo-media/'.$file);
        if ($file==='guide.pdf') {
            $pdf=new \Mpdf\Mpdf(['tempDir'=>storage_path('app/mpdf')]);
            $pdf->WriteHTML('<h1>QAHWA / Identity notes</h1><h2>01 &nbsp; Clear space</h2><p>Keep one cap height free around the wordmark. Use the symbol alone on small lids.</p><h2>02 &nbsp; Colour</h2><p style="background:#38251C;color:#F3E5D6;padding:24px">Roast #38251C &nbsp; / &nbsp; Oat #F3E5D6</p><h2>03 &nbsp; Packaging</h2><p>Use uncoated paper and a single dark ink. Place the origin above the roast date, aligned to the left edge.</p>');
            $bytes=$pdf->Output('','S');
        } elseif($file==='mono.jpg') {
            $image=imagecreatefromjpeg(public_path('demo-media/ibrahim-ceramics.jpg'));
            imagefilter($image,IMG_FILTER_GRAYSCALE);
            ob_start(); imagejpeg($image,null,90); $bytes=ob_get_clean();
        } else {
            $bytes=file_get_contents($source);
        }
        $path='portfolio/blocks/'.Str::uuid().'.'.pathinfo($file,PATHINFO_EXTENSION);
        throw_unless(Storage::disk('local')->put($path,$bytes),\RuntimeException::class);
        return $path;
    }
}
