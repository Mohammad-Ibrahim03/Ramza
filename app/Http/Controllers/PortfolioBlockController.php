<?php

namespace App\Http\Controllers;

use App\Models\{PortfolioBlock, PortfolioItem, User};
use App\Services\PortfolioMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\{Rule,ValidationException};

class PortfolioBlockController extends Controller
{
    private function owner(PortfolioItem $item): void
    {
        abort_unless(auth()->id() === $item->freelancer_id, 403);
    }

    private const PALETTE_RULES = ['required','string','regex:/\A#[a-fA-F0-9]{6}(?:\s*,\s*#[a-fA-F0-9]{6}){0,9}\z/'];

    public function edit(PortfolioItem $item)
    {
        $this->owner($item);
        return view('marketplace.work.builder', ['item'=>$item->load('blocks')]);
    }

    public function store(Request $request, PortfolioItem $item, PortfolioMedia $media)
    {
        $this->owner($item);
        $types = PortfolioMedia::RULES;
        $type = $request->validate(['type'=>['required','string',Rule::in([...array_keys($types),'text','palette','compare'])]])['type'];
        $data = $request->validate([
            'caption'=>'nullable|string|max:180',
            'content'=>match ($type) {
                'text'=>'required|string|max:30000',
                'palette'=>self::PALETTE_RULES,
                default=>'prohibited',
            },
            'file'=> $type==='compare' ? 'required|file|'.$types['image'] : (isset($types[$type]) ? 'required|file|'.$types[$type] : 'prohibited'),
            'after'=> $type==='compare' ? 'required|file|'.$types['image'] : 'prohibited',
        ]);
        if ($type === 'compare') {
            [$w,$h] = getimagesize($data['file']->getRealPath());
            [$aw,$ah] = getimagesize($data['after']->getRealPath());
            if ($w*$ah !== $aw*$h) throw ValidationException::withMessages(['after'=>'Use the same aspect ratio for both images.']);
        }
        $files = [];
        try {
            foreach (['file','after'] as $field) {
                if ($request->hasFile($field)) {
                    $files[$field] = $media->save($request->file($field), $type==='compare' ? 'image' : $type);
                }
            }
            DB::transaction(function () use ($item,$type,$data,$files) {
                $locked = PortfolioItem::lockForUpdate()->findOrFail($item->id);
                $this->owner($locked);
                $position = $locked->blocks()->count();
                if ($position >= 24) throw ValidationException::withMessages(['type'=>'Maximum 24 sections per project.']);
                $locked->blocks()->create([
                    'type'=>$type,'position'=>$position,'content'=>$data['content'] ?? null,
                    'storage_path'=>$files['file'] ?? null,
                    'metadata'=>['caption'=>$data['caption'] ?? '', 'after'=>$files['after'] ?? null],
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_values($files));
            throw $e;
        }
        return back()->with('status','Section added.');
    }

    public function arrange(Request $request, PortfolioItem $item)
    {
        $this->owner($item);
        $data = $request->validate(['order'=>'required|array|max:24','order.*'=>'uuid|distinct',
            'caption'=>'nullable|array|max:24','caption.*'=>'nullable|string|max:180',
            'palette'=>'nullable|array|max:24','palette.*'=>self::PALETTE_RULES,
            'body'=>'nullable|array|max:24','body.*'=>'required|string|max:30000','remove'=>'nullable|uuid']);
        DB::transaction(function () use ($item,$data) {
            $locked = PortfolioItem::lockForUpdate()->findOrFail($item->id);
            $blocks = $locked->blocks()->get()->keyBy('id');
            abort_unless($blocks->count()===count($data['order']) && !$blocks->keys()->diff($data['order'])->count(),409);
            $position = 0;
            foreach ($data['order'] as $id) {
                $block = $blocks[$id];
                if (($data['remove'] ?? '')===$id) {
                    $block->delete();
                    continue;
                }
                $block->position = $position++;
                $block->metadata = [...($block->metadata ?? []),'caption'=>$data['caption'][$id] ?? ''];
                if ($block->type==='palette') $block->content = $data['palette'][$id] ?? $block->content;
                if ($block->type==='text') $block->content = $data['body'][$id] ?? $block->content;
                if ($block->isDirty()) $block->save();
            }
        });
        return back()->with('status','Project sections updated.');
    }

    public function show(PortfolioBlock $block, string $side='main')
    {
        $item = $block->item;
        abort_unless($item && ($item->is_public || auth()->user()?->is_active && auth()->id()===$item->freelancer_id)
            && User::whereKey($item->freelancer_id)->where('is_active',true)->where('role','freelancer')->exists(),404);
        $path = $side==='after' ? ($block->metadata['after'] ?? null) : $block->storage_path;
        abort_unless($path && str_starts_with($path,'portfolio/blocks/') && Storage::disk('local')->exists($path),404);
        $headers = ['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'];
        if ($block->type==='model') $headers['Content-Type']='model/gltf-binary';
        if ($block->type==='pdf') {
            $headers['Content-Type']='application/pdf';
            $headers['Content-Disposition']='inline; filename="portfolio.pdf"';
            $headers['Content-Security-Policy']="script-src 'none'; frame-ancestors 'none'";
        }
        return response()->file(Storage::disk('local')->path($path),$headers);
    }
}
