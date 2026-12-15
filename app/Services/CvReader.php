<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\RuntimeException;

class CvReader
{
    private const SECTIONS = [
        'summary' => 'summary', 'professional summary' => 'summary', 'profile' => 'summary', 'objective' => 'summary', 'about me' => 'summary',
        'skills' => 'skills', 'technical skills' => 'skills', 'core skills' => 'skills', 'tools' => 'skills', 'core competencies' => 'skills',
        'education' => 'education', 'academic background' => 'education',
        'experience' => 'experience', 'work experience' => 'experience', 'professional experience' => 'experience', 'employment history' => 'experience',
        'projects' => 'projects', 'selected projects' => 'projects', 'personal projects' => 'projects',
        'certifications' => 'certifications', 'certificates' => 'certifications', 'languages' => 'languages',
        'المهارات' => 'skills', 'الخبرات' => 'experience', 'الخبرة العملية' => 'experience', 'التعليم' => 'education',
        'نبذة عني' => 'summary', 'اللغات' => 'languages', 'الشهادات' => 'certifications', 'المشاريع' => 'projects',
    ];

    public function text(string $path): string
    {
        $python = config('marketplace.pdf_python');
        $command = $python && ! config('marketplace.pdftotext')
            ? [$python, '-X', 'utf8', __DIR__.'/Ai/extract_cv.py', $path]
            : [config('marketplace.pdftotext') ?: 'pdftotext', '-enc', 'UTF-8', $path, '-'];
        try {
            $result = Process::timeout(5)->run($command);

            return $result->successful() ? trim($result->output()) : '';
        } catch (RuntimeException|\Illuminate\Process\Exceptions\ProcessTimedOutException) {
            return '';
        }
    }

    public function suggestions(string $text): array
    {
        $text = mb_substr($text, 0, 60000);
        $data = [];
        $header = [];
        $section = null;
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim(preg_replace('/^[\s•▪·]+/u', '', $line));
            if ($line === '') {
                continue;
            }
            $parts = preg_split('/[:：]/u', $line, 2);
            $key = self::SECTIONS[mb_strtolower(trim($parts[0]))] ?? null;
            if ($key) {
                $section = $key;
                $line = trim($parts[1] ?? '');
                if ($line === '') {
                    continue;
                }
            }
            if ($section) {
                $data[$section][] = $line;
            } else {
                $header[] = $line;
            }
        }
        foreach ($data as $key => $lines) {
            $data[$key] = implode("\n", $lines);
        }
        $contact = implode("\n", array_slice($header, 0, 10));
        if (preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}/i', $contact, $m)) {
            $data['email'] = $m[0];
        }
        if (preg_match('/(?<!\d)\+?\d[\d ().-]{7,18}\d(?!\d)/', $contact, $m)) {
            $data['phone'] = $m[0];
        }
        if (preg_match('~https?://[^\s|]+~i', $contact, $m)) {
            $data['website'] = $m[0];
        }
        foreach (['name', 'headline'] as $index => $field) {
            $line = $header[$index] ?? '';
            if (preg_match('/^[\pL][\pL\pM .&+\/\-]{2,95}$/u', $line) && ! in_array(strtolower($line), ['resume', 'curriculum vitae'])) {
                $data[$field] = $line;
            }
        }
        $skills = preg_split('/[,;•|،\n]+/u', $data['skills'] ?? '');
        if (! isset($data['skills'])) {
            foreach (['Laravel', 'PHP', 'JavaScript', 'TypeScript', 'React', 'Vue', 'MySQL', 'Python', 'Git', 'Figma', 'Illustrator', 'Photoshop', 'InDesign', 'After Effects', 'Premiere Pro', 'Blender', 'AutoCAD', 'Revit', 'SketchUp', 'Copywriting', 'Typography', 'Branding', 'Video Editing', 'Sound Design'] as $skill) {
                if (preg_match('/\b'.preg_quote($skill, '/').'\b/i', $text)) {
                    $skills[] = $skill;
                }
            }
        }
        $data['skills'] = implode(', ', array_unique(array_filter(array_map('trim', $skills))));

        return array_filter($data);
    }
}
