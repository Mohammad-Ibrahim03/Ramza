<?php
// Run with php scripts/benchmark-lists.php. All writes target connection-local temporary tables.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!$app->environment('local', 'testing')) {
    throw new RuntimeException('Local MariaDB only');
}
$db = DB::connection()->getPdo();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$prefix = 'ramza_bench_'.bin2hex(random_bytes(6)).'_';
$sql = fn ($s) => str_replace('@', $prefix, $s);
$stamp = "timestampadd(second,seq,'2025-01-01')";
$fixtures = [
    'job_openings' => "id,client_id,title,description,created_at,deleted_at) select lpad(seq,36,'0'),md5(seq%500),'Design',repeat('d',240),$stamp,if(seq%9=0,$stamp,null)",
    'job_applications' => "id,job_opening_id,freelancer_id,cover_letter,created_at) select lpad(seq,36,'0'),md5(if(seq%10=0,0,seq%9999+1)),lpad(seq,36,'0'),repeat('c',150),$stamp",
    'tickets' => "id,project_id,opened_by,reason,status,opened_at,resolve_by,freelancer_share_cents,client_refund_cents,platform_cut_cents) select lpad(seq,36,'0'),lpad(seq,36,'0'),md5(seq%100),repeat('r',120),if(seq%10=0,'open','resolved'),$stamp,$stamp,100,0,0",
    'applications' => "id,applicant_email,applicant_name,kind,status,submitted_at,due_at,documents) select lpad(seq,36,'0'),concat(seq,'-test'),'Sample','graduate',if(seq%10=0,'pending','approved'),$stamp,$stamp,'[1]'",
    'subscriptions' => "id,user_id,plan_id,status,current_period_end) select lpad(seq,36,'0'),md5((seq-1)%10000),1,if(seq>90000,'active','expired'),'2030-01-01'",
    'analytics_events' => "user_id,session_id,event,path,duration_ms,created_at,props) select md5(seq%1000),md5(seq),elt(1+seq%3,'page_view','profile_impression','page_leave'),concat('/talent/',md5(seq%5000)),3000,$stamp,'{}'",
    'messages' => "id,sender_id,conversation_id,body) select seq,lpad(seq,36,'0'),md5(seq%100),repeat('m',100)",
    'projects' => "id,proposal_id,client_id,freelancer_id,status,deadline_at) select lpad(seq,36,'0'),lpad(seq,36,'0'),md5(seq%100),md5(seq%10),'completed',$stamp",
];
foreach ($fixtures as $table => $select) {
    $db->exec("CREATE TEMPORARY TABLE $prefix$table LIKE $table");
    foreach ($db->query("SHOW INDEX FROM $prefix$table")->fetchAll(PDO::FETCH_ASSOC) as $index) {
        if ($index['Seq_in_index'] == 1 && str_starts_with($index['Key_name'], 'ramza_list_')) {
            $db->exec("DROP INDEX ".$index['Key_name']." ON $prefix$table");
        }
    }
    $db->exec("INSERT INTO $prefix$table ($select FROM seq_1_to_100000");
    echo "$table ready\n";
}
$jobs = "select j.*, (select count(*) from @job_applications a where a.job_opening_id=j.id) applicants from @job_openings j where j.deleted_at is null order by j.created_at desc,j.id ";
$talent = "select count(s.plan_id) from (select md5(seq-1) uid from seq_1_to_10000) fp left join @subscriptions s on ";
$cases = [
    'jobs' => [$jobs.'asc limit 15',$jobs.'desc limit 15'],
    'admin jobs' => [$jobs.'desc limit 12'],
    'candidates' => ["select * from @job_applications where job_opening_id=md5(0) order by created_at desc,id desc limit 10"],
    'support' => ["select * from @tickets where status!='resolved' order by opened_at desc,id desc limit 10"],
    'applications' => ["select * from @applications order by submitted_at desc,id desc limit 10"],
    'pending' => ["select * from @applications where status='pending' order by submitted_at desc,id desc limit 10"],
    'talent plans' => [$talent."s.user_id=fp.uid and s.status='active' and s.current_period_end>'2026-01-01'", $talent."s.active_user_id=fp.uid and s.current_period_end>'2026-01-01'"],
    'dwell' => ["select date(created_at),sum(duration_ms) from @analytics_events where user_id=md5(1) and event='page_leave' and duration_ms is not null and created_at between '2025-01-01' and '2025-01-08' group by date(created_at)"],
    'visibility' => ["select count(distinct case when event='profile_impression' then session_id end),sum(event='page_view') from @analytics_events where path=concat('/talent/',md5(3)) and event in ('page_view','profile_impression') and created_at>='2025-01-01' and created_at<'2025-02-01' and (user_id is null or user_id!=md5(2))"],
    'chat' => ["select * from @messages where conversation_id=md5(0) order by id desc limit 30"],
    'project counts' => ["select status,count(*) n from @projects where freelancer_id=md5(0) group by status"],
];
$indexes = [
    'job_openings'=>'deleted_at,created_at,id',
    'job_applications'=>'job_opening_id,created_at,id',
    'tickets'=>'opened_at,id,status',
    'applications'=>'submitted_at,id',
];
foreach (['before','after'] as $phase => $label) {
    if ($phase) {
        $db->exec("CREATE INDEX bench_pending ON {$prefix}applications(status,submitted_at,id)");
        $db->exec("ALTER TABLE {$prefix}analytics_events ADD INDEX bench_activity(user_id,event,created_at,duration_ms), ADD INDEX bench_path(path(48),created_at)");
        foreach ($indexes as $table => $columns) {
            $db->exec("CREATE INDEX bench_order ON $prefix$table ($columns)");
        }
    }
    foreach ($cases as $case => $pair) {
        $query = $sql($pair[$phase] ?? $pair[0]);
        $plan = $db->query("ANALYZE $query")->fetch(PDO::FETCH_ASSOC);
        $times = [];
        for ($i=0; $i<10; $i++) {
            $start = hrtime(true);
            $rows = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
            if ($i) $times[] = (hrtime(true)-$start)/1e6;
            if ($phase && $rows !== $expected[$case]) throw new RuntimeException($case);
            $expected[$case] = $rows;
        }
        sort($times);
        printf("%s %-16s %.3f ms rows=%s %s\n",$label,$case,$times[4],$plan['r_rows'],$plan['Extra']);
    }
}

// Alternate identical batches to expose the write cost of both new analytics indexes.
$db->exec("CREATE TEMPORARY TABLE {$prefix}base_events LIKE {$prefix}analytics_events");
$db->exec("ALTER TABLE {$prefix}base_events DROP INDEX bench_activity, DROP INDEX bench_path");
$db->exec("CREATE TEMPORARY TABLE {$prefix}more_events LIKE {$prefix}analytics_events");
foreach (range(1, 10) as $batch) {
    foreach ($batch % 2 ? ['base','more'] : ['more','base'] as $version) {
        $start = hrtime(true);
        $db->exec("INSERT INTO {$prefix}{$version}_events (".$fixtures['analytics_events']." FROM seq_1_to_1000");
        if ($batch > 1) $writes[$version][] = (hrtime(true)-$start)/1e6;
    }
}
foreach ($writes as $version => $samples) {
    sort($samples);
    printf("%s events per 1000: %.3f ms\n", $version, $samples[4]);
}
