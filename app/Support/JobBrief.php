<?php

namespace App\Support;

use App\Models\JobOpening;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class JobBrief
{
    // Only standalone headings change sections. Preserve all other free-form text.
    public static function parse(string $description): array
    {
        $sections = [];
        $heading = 'overview';
        foreach (preg_split('/\R/u', $description) as $line) {
            if (preg_match('/^(overview|deliverables|requirements|schedule and budget|how to apply):?$/i', trim($line), $match)) {
                $heading = strtolower($match[1]);
                continue;
            }
            $sections[$heading][] = $line;
        }
        $sections = array_filter(array_map(fn ($lines) => trim(implode("\n", $lines)), $sections), 'strlen');
        return $sections;
    }

    public static function fields(JobOpening $job): array
    {
        if ($job->opening_details !== null) {
            return ['title' => $job->title] + $job->opening_details;
        }

        $sections = self::parse($job->description);
        $title = explode(' | ', $job->title, 2);
        $requirements = preg_split('/\s+We provide\s+/i', $sections['requirements'] ?? '', 2);
        $steps = $sections['how to apply'] ?? '';
        $note = '';
        if (preg_match('/^Share ([^,]+), (a reel) and (your [^.]+)\.(.*)$/is', $steps, $matches)) {
            $steps = "Share {$matches[1]}\nAdd {$matches[2]}\nGive {$matches[3]}";
            $note = trim($matches[4]);
        }
        $fields = [
            'title' => $title[0], 'location' => $title[1] ?? '',
            'overview' => $sections['overview'] ?? '', 'deliverables' => $sections['deliverables'] ?? '',
            'requirements' => $requirements[0], 'provided' => $requirements[1] ?? '',
            'steps' => $steps, 'note' => $note,
        ];
        $schedule = $sections['schedule and budget'] ?? '';
        if (preg_match('/^First selects (.+?)\. Final delivery within (\w+) days, with (\w+) revision rounds?\. Fixed budget USD (\d+(?:\.\d{1,2})?) (.+)$/i', $schedule, $matches)) {
            $fields['milestone'] = 'First selects '.$matches[1];
            $fields['delivery'] = 'Final delivery within '.$matches[2].' days';
            $fields['budget'] = $matches[4];
            $fields['budget_note'] = $matches[5];
            if (is_numeric($matches[3]) || strtolower($matches[3]) === 'one') {
                $fields['revisions'] = is_numeric($matches[3]) ? $matches[3] : 1;
            } else {
                $fields['delivery'] .= ', with '.$matches[3].' revision rounds';
            }
        } else {
            if (preg_match('/^Fixed budget USD (\d+(?:\.\d{1,2})?)(?:\s+(.*))?$/i', $schedule, $budget)) {
                $fields['budget'] = $budget[1];
                $fields['budget_note'] = $budget[2] ?? '';
            } else {
                $fields['schedule'] = $schedule;
            }
        }

        return $fields;
    }

    public static function validated(Request $request): array
    {
        if (!$request->has('overview') && !$request->route('job')?->opening_details) {
            // Older forms submit a single plain-text description.
            return $request->validate(['title' => 'required|string|max:150', 'description' => 'required|string|max:6000'])
                + ['opening_details' => null];
        }
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'location' => 'nullable|string|max:150',
            'arrangement' => 'nullable|string|max:100',
            'overview' => 'required|string|max:6000',
            'deliverables' => 'nullable|string|max:6000',
            'requirements' => 'nullable|string|max:6000',
            'provided' => 'nullable|string|max:6000',
            'milestone' => 'nullable|string|max:250',
            'delivery' => 'nullable|string|max:250',
            'revisions' => 'nullable|integer|min:0|max:999',
            'budget' => 'nullable|numeric|decimal:0,2|min:0.01|max:99999999.99',
            'budget_note' => 'nullable|string|max:250',
            'schedule' => 'nullable|string|max:6000',
            'steps' => 'nullable|string|max:6000',
            'note' => 'nullable|string|max:6000',
        ]);
        $title = $data['title'];
        unset($data['title']);
        $data = array_filter($data, fn ($value) => filled($value));
        $description = [$data['overview']];
        foreach (self::groups($data) as $label => $items) {
            foreach ($items as $key => $item) {
                if (is_string($key)) {
                    $items[$key] = $key.': '.$item;
                }
            }
            $description[] = $label."\n".implode("\n", $items);
        }

        $text = implode("\n\n", $description);
        // MySQL TEXT limits bytes, while field validation counts characters.
        if (strlen($text) > 65535) {
            throw ValidationException::withMessages(['overview' => 'The combined opening is too long. Shorten one or more sections.']);
        }

        return ['title' => $title, 'description' => $text, 'opening_details' => $data];
    }

    public static function groups(array $fields): array
    {
        $timing = [
            'First milestone' => $fields['milestone'] ?? '',
            'Delivery' => $fields['delivery'] ?? '',
            'Revisions' => isset($fields['revisions']) ? $fields['revisions'].' revision round'.($fields['revisions'] == 1 ? '' : 's') : '',
            'Budget' => trim((isset($fields['budget']) ? 'Fixed budget USD '.$fields['budget'].' ' : '').($fields['budget_note'] ?? '')),
            'Schedule' => $fields['schedule'] ?? '',
        ];
        return array_filter([
            'Location' => array_filter([$fields['location'] ?? '', $fields['arrangement'] ?? ''], 'strlen'),
            'Deliverables' => self::items($fields['deliverables'] ?? ''),
            'Requirements' => array_filter(['You bring' => $fields['requirements'] ?? '', 'We provide' => $fields['provided'] ?? ''], 'strlen'),
            'Schedule and budget' => array_filter($timing, 'strlen'),
            'How to apply' => self::items($fields['steps'] ?? ''),
            'Application note' => array_filter([$fields['note'] ?? ''], 'strlen'),
        ]);
    }

    private static function items(string $text): array
    {
        return array_values(array_filter(array_map(fn ($line) => preg_replace('/^(?:\d+[.)]|[-*•])\s+/u', '', trim($line)), preg_split('/\R/u', $text)), 'strlen'));
    }
}
