<?php

namespace Tests\Feature;

use App\Services\Ai\GeminiMarketplace;
use App\Services\Ai\WorkSignals;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiIsolationTest extends TestCase
{
    public function test_primary_and_fallback_only_receive_fixed_work_terms(): void
    {
        config(['services.gemini.key'=>'test-isolation','services.gemini.model'=>'gemini-test-primary',
            'services.gemini.fallback_model'=>'gemini-test-backup','services.gemini.fallback_key'=>'test-backup']);
        Http::fake(['*'=>Http::response([], 200)]);
        $ai = app(GeminiMarketplace::class);
        $secret = 'Nadia Qasem محمد ابراهيم +962791234567 nadia@brand.com https://work.example/logo @logo 077 45 OakStreet 01a212a6-e060-7876-8208-f1abdd73a6a4';
        $ai->classify("payments $secret");
        $ai->clarify(collect(["logo $secret"]));
        $ai->jobCriteria("designer $secret", "branding $secret");
        $ai->matchDelivery(['logo '.$secret], ['Nadia_Qasem_logo.png']);
        $ai->reviewSearchBrief("logo $secret", [['question'=>"style $secret",'answer'=>"minimalist $secret",'id'=>$secret]]);
        $expected = [
            ['question'=>'payments'],
            ['messages'=>['logo']],
            ['title'=>'designer','description'=>'branding'],
            ['requirements'=>['logo'],'files'=>['logo png']],
            ['description'=>'logo','clarifications'=>[['question'=>'style','answer'=>'minimalist']]],
        ];
        Http::assertSentCount(10);
        foreach (Http::recorded() as $i => [$request]) {
            $this->assertSame($expected[intdiv($i,2)], json_decode($request['contents'][0]['parts'][0]['text'],true));
            $this->assertStringNotContainsString('Nadia',$request->body());
            $this->assertStringContainsString($i%2 ? 'gemini-test-backup' : 'gemini-test-primary',$request->url());
        }
    }

    public function test_unrecognized_fields_and_identity_only_inputs_stay_local(): void
    {
        $this->assertSame([],WorkSignals::payload(['question'=>'logo','user'=>'Nadia']));
        $this->assertSame([],WorkSignals::payload(['description'=>'Nadia Qasem 123456','clarifications'=>null]));
        $this->assertSame(['messages'=>['تصميم شعار']],WorkSignals::payload(['messages'=>['محمد تصميم شعار']]));
    }
}
