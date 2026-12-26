<?php

namespace App\Support;

final class PageMetadata
{
    public static function build(string $title, array $data): array
    {
        $title = trim($title);
        $profile = $data['profile'] ?? null;
        $user = $data['user'] ?? null;
        $section = $data['section'] ?? null;
        $item = $data['item'] ?? null;
        $avatar = $data['avatar'] ?? null;
        $isOwner = $data['isOwner'] ?? false;
        $trail = [];
        $imageAlt = 'RAMZA';
        $listing = null;
        $routeName = request()->route()?->getName();
        $descriptions = [
            'landing' => 'Find independent designers, filmmakers, architects and writers in Jordan. Explore portfolios, compare services and hire creative talent on RAMZA.',
            'talent.index' => 'Browse creative professionals by discipline, explore their work and compare client reviews to find the right freelancer for your brief.',
            'about' => 'Learn how RAMZA connects creative talent in Jordan with clients worldwide, from the first proposal to final delivery.',
            'terms' => 'Read how RAMZA handles project agreements, payments, delivery, reviews and disputes.',
            'applications.create' => 'Apply to join RAMZA as a creative professional and showcase your services and portfolio to clients.',
        ];
        $description = $descriptions[$routeName] ?? null;
        $canonical = url()->current();
        $type = 'WebPage';
        $image = asset('images/ramza-icon.png');
        $page = max(1, request()->integer('page', 1));
        if ($routeName === 'landing') {
            $title = 'Hire creative talent from Jordan';
            $type = 'WebSite';
        } elseif ($routeName === 'talent.index') {
            $type = 'CollectionPage';
            $listing = $data['talent'];
            if (SearchMetadata::directoryFilters(request()->query())) {
                $description = null;
            } elseif ($page > 1) {
                $canonical = route('talent.index', ['page' => $page]);
                $title .= ' · Page '.$page;
            }
        } elseif (in_array($routeName, ['talent.show', 'talent.short'], true) && isset($profile, $user, $section)) {
            $canonical = ProfileUrl::to($user->id);
            $title = $user->full_name;
            $trail = [['Find talent', route('talent.index')], [$user->full_name, $canonical]];
            if ($section === 'portfolio') {
                $trail[] = ['Portfolio', ProfileUrl::to([$user->id, 'section' => 'portfolio'])];
            }
            $imageAlt = $avatar ? $user->full_name : $imageAlt;
            $image = $avatar ? url($avatar) : $image;
            if (isset($item)) {
                $title = $item->title.' · '.$title;
                $description = $item->is_public ? ($item->description ?: 'Explore '.$title.' on RAMZA.') : null;
                $canonical = ProfileUrl::to([$user->id, 'section' => 'portfolio', 'work' => $item->id]);
                $type = 'CreativeWork';
                $trail[] = [$item->title, $canonical];
                if ($item->is_public && ($workImage = SearchMetadata::workImage($item))) {
                    $image = $workImage;
                    $imageAlt = $item->title;
                }
            } elseif ($section === 'portfolio') {
                $type = 'CollectionPage';
                $listing = $data['items'];
                $title .= ' · Portfolio'.($page > 1 ? ' · Page '.$page : '');
                $description = 'Explore projects and selected work by '.$user->full_name.' on RAMZA.';
                $canonical = ProfileUrl::to([$user->id, 'section' => 'portfolio'] + ($page > 1 ? ['page' => $page] : []));
            } else {
                if (request('section') === 'overview' && (\App\Support\DisplayPreferences::read($user)['start'] ?? '') === 'portfolio') {
                    $canonical = ProfileUrl::to([$user->id, 'section' => 'overview']);
                }
                $type = 'ProfilePage';
                $title .= ' · '.($profile->headline ?: 'Creative freelancer');
                $description = $profile->bio ?: 'Explore services, portfolio and client reviews for '.$user->full_name.' on RAMZA.';
            }
        }

        if (! $description) {
            return ['title' => $title, 'indexable' => false];
        }

        $summary = SearchMetadata::summary($description) ?: SearchMetadata::summary($title).' | RAMZA';
        $schema = ['@context' => 'https://schema.org', '@type' => $type, 'url' => $canonical,
            'name' => $type === 'WebSite' ? 'RAMZA' : $title, 'description' => $summary, 'image' => $image];
        if (! in_array($type, ['ProfilePage', 'CreativeWork'], true)) {
            $schema['inLanguage'] = 'en';
        }
        if ($type === 'WebSite') {
            $schema['publisher'] = ['@type' => 'Organization', 'name' => 'RAMZA', 'url' => route('landing'), 'logo' => asset('images/ramza-icon.png')];
        } elseif ($type === 'ProfilePage') {
            $schema['mainEntity'] = ['@type' => 'Person', 'name' => $user->full_name, 'url' => $canonical];
        } elseif ($type === 'CreativeWork') {
            $schema['creator'] = ['@type' => 'Person', 'name' => $user->full_name, 'url' => ProfileUrl::to($user->id)];
        }
        if ($listing && $listing->isNotEmpty() && ! ($isOwner ?? false)) {
            $entries = [];
            foreach ($listing as $entry) {
                $directory = $routeName === 'talent.index';
                $entries[] = ['@type' => 'ListItem', 'position' => $listing->firstItem() + count($entries),
                    'name' => $directory ? $entry->full_name : $entry->title,
                    'url' => ProfileUrl::to($directory ? $entry->user_id : [$user->id, 'section' => 'portfolio', 'work' => $entry->id])];
            }
            $schema['mainEntity'] = ['@type' => 'ItemList', 'itemListElement' => $entries];
        }
        if ($trail) {
            if ($type === 'CreativeWork') {
                $schema['mainEntityOfPage'] = ['@type' => 'WebPage', 'url' => $canonical, 'breadcrumb' => SearchMetadata::breadcrumbs($trail)];
            } else {
                $schema['breadcrumb'] = SearchMetadata::breadcrumbs($trail);
            }
        }

        return compact('title', 'summary', 'canonical', 'type', 'image', 'imageAlt', 'schema') + [
            'indexable' => true,
            'card' => isset($workImage) ? 'summary_large_image' : 'summary',
        ];
    }
}
