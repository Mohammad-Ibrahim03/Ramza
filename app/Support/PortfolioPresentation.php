<?php

namespace App\Support;

final class PortfolioPresentation
{
    public static function colours(?string $content): array
    {
        $values = array_map('trim', explode(',', (string) $content));
        return array_filter($values, fn ($hex) => !preg_match('/^#[a-f0-9]{6}$/iD', $hex)) ? [] : $values;
    }

    public static function roles(string $caption, array $colours, bool $digital): array
    {
        $parts = explode(':', $caption, 2);
        $roles = array_map('trim', explode(',', $parts[1] ?? $caption));
        if (count($roles) === count($colours) && count($roles) > 1 && !in_array('', $roles, true)) {
            return $roles;
        }
        if (!$digital) return [];
        return array_map(fn ($i) => 'Colour '.($i + 1), array_keys($colours));
    }

    public static function states(string $text, bool $digital): array
    {
        $rows = [];
        $recognized = 0;
        foreach (preg_split('/\R+/u', trim($text)) as $line) {
            if (!preg_match('/^([^:]{1,48}):\s*(.+)$/u', $line, $match)) return [];
            $name = trim($match[1]);
            $kind = match (strtolower($name)) {
                'default','idle','normal','ready' => 'default',
                'pending','loading','processing' => 'pending',
                'unavailable','disabled','error','failed' => 'unavailable',
                'success','confirmed','complete' => 'success',
                'hover','active','focus','pressed' => 'active',
                default => null,
            };
            if ($kind) $recognized++;
            $rows[] = [$name, $match[2], $kind];
        }
        return $recognized >= 2 || ($digital && $recognized && count($rows)>1) ? $rows : [];
    }
}
