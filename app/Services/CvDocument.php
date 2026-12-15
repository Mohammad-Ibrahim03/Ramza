<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use ZipArchive;

class CvDocument
{
    public const FIELDS = [
        'name' => ['Full name', 150], 'headline' => ['Professional title', 150],
        'email' => ['Email', 254], 'phone' => ['Phone', 50], 'city' => ['Location', 100],
        'website' => ['Portfolio URL', 500], 'summary' => ['Professional summary', 4000],
        'skills' => ['Skills', 1000], 'experience' => ['Experience', 6000],
        'projects' => ['Selected projects', 6000], 'education' => ['Education', 2500],
        'certifications' => ['Certifications', 1500], 'languages' => ['Languages', 500],
    ];

    public function lines(array $fields): array
    {
        $lines = [['Name', $fields['name']]];
        if (! empty($fields['headline'])) {
            $lines[] = ['Title', $fields['headline']];
        }
        $contact = implode(' | ', array_filter([$fields['email'] ?? '', $fields['phone'] ?? '', $fields['city'] ?? '']));
        if ($contact) {
            $lines[] = ['Text', $contact];
        }
        if (! empty($fields['website'])) {
            $lines[] = ['Text', $fields['website']];
        }
        foreach (array_slice(self::FIELDS, 6) as $key => [$label]) {
            if (blank($fields[$key] ?? null)) {
                continue;
            }
            $lines[] = ['Heading', $label];
            if ($key === 'projects') {
                foreach (preg_split('/\R\h*\R/u', str_replace("\r\n", "\n", trim($fields[$key])), -1, PREG_SPLIT_NO_EMPTY) as $project) {
                    $parts = preg_split('/\R/u', trim($project));
                    if (count($parts) === 1) {
                        $parts = explode(' - ', $parts[0], 2);
                    }
                    $lines[] = [count($parts) > 1 ? 'Project' : 'Standalone', trim(array_shift($parts))];
                    foreach ($parts as $detail) {
                        $detail = preg_replace('/^[-*•]\s+/u', '', trim($detail));
                        if ($detail !== '') {
                            $lines[] = ['Bullet', '• '.$detail];
                        }
                    }
                }
                continue;
            }
            if ($key === 'skills') {
                foreach (preg_split('/[;\r\n]+|[,،]\h*(?=[^:,،;\r\n]{1,45}:)/u', $fields[$key], -1, PREG_SPLIT_NO_EMPTY) as $group) {
                    if (preg_match('/^([^:,،]{1,45}:)\s*(.+)$/u', trim($group), $match)) {
                        $lines[] = ['SkillLabel', $match[1]];
                        $lines[] = ['Text', $match[2]];
                    } elseif (filled($group)) {
                        $lines[] = ['Text', trim($group)];
                    }
                }
                continue;
            }
            foreach (preg_split('/\R/u', trim($fields[$key])) as $line) {
                if (filled($line)) {
                    $lines[] = ['Text', trim($line)];
                }
            }
        }

        return $lines;
    }

    public function pdf(array $fields): string
    {
        $dir = storage_path('app/private/pdf-runtime');
        File::ensureDirectoryExists($dir);
        $pdf = new Mpdf(['format' => 'A4', 'tempDir' => $dir, 'default_font' => 'dejavusans',
            'margin_left' => 18, 'margin_right' => 18, 'margin_top' => 16, 'margin_bottom' => 16]);
        $pdf->SetTitle($fields['name'].' - CV');
        $html = '<style>p{margin:0 0 4pt;font-size:11pt;line-height:1.4;color:#232337}
        .Name,.Title,.Heading{font-weight:bold;color:#392359}.Name{font-size:21pt}
        .Title{font-size:12pt}.Heading{font-size:13pt}
        .Project,.Standalone,.SkillLabel{font-size:11.5pt;font-weight:bold;color:#191529;margin-top:7pt;margin-bottom:2pt}
        .Project,.SkillLabel{page-break-after:avoid}.Bullet{margin-left:12pt;text-indent:-12pt}.Heading{margin-top:11pt;border-bottom:1px solid #d7cde4;page-break-after:avoid}</style>';
        foreach ($this->lines($fields) as [$style,$text]) {
            $dir = preg_match('/^\p{Arabic}/u', $text) ? 'rtl' : 'ltr';
            $html .= '<p class="'.$style.'" dir="'.$dir.'">'.e($text).'</p>';
        }
        $pdf->WriteHTML($html);

        return $pdf->OutputBinaryData();
    }

    public function word(array $fields): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cv-');
        try {
            $zip = new ZipArchive;
            if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Word export unavailable.');
            }
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
            $xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>';
            foreach ($this->lines($fields) as [$style,$text]) {
                $size = match ($style) {
                    'Name' => 42, 'Heading' => 26, 'Title' => 24, 'Text', 'Bullet' => 22, default => 23
                };
                $heading = $style === 'Heading';
                $subheading = in_array($style, ['Project', 'Standalone', 'SkillLabel'], true);
                $plain = in_array($style, ['Text', 'Bullet'], true);
                $xml .= '<w:p><w:pPr>'.(in_array($style, ['Project','SkillLabel'], true) ? '<w:keepNext/>' : '').($heading ? '<w:keepNext/><w:pBdr><w:bottom w:val="single" w:sz="5" w:color="D7CDE4"/></w:pBdr>' : '')
                    .(preg_match('/^\p{Arabic}/u', $text) ? '<w:bidi/>' : '')
                    .'<w:spacing w:before="'.($heading ? 220 : ($subheading ? 140 : 0)).'" w:after="90" w:line="300"/>'.($style === 'Bullet' ? '<w:ind w:left="240" w:hanging="240"/>' : '').'</w:pPr><w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
                    .($plain ? '<w:color w:val="232337"/>' : '<w:b/><w:bCs/><w:color w:val="'.($subheading ? '191529' : '392359').'"/>')
                    .'<w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/></w:rPr><w:t>'
                    .htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</w:t></w:r></w:p>';
            }
            $xml .= '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="900" w:bottom="900" w:left="1020" w:right="1020"/></w:sectPr></w:body></w:document>';
            $zip->addFromString('word/document.xml', $xml);
            $zip->close();

            return file_get_contents($tmp);
        } finally {
            if ($tmp && is_file($tmp)) {
                unlink($tmp);
            }
        }
    }
}
