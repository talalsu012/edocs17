<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * عرض نص الخطاب: فقرات، وجداول بصيغة الأعمدة المفصولة بـ |
 *   | # | الكلية | رقم الحساب |
 *   | 1 | كلية الطب | 1050120978 |
 * السطر الأول رأس الجدول، وسطر الفواصل (---) اختياري. كل النص يُهرَّب (لا HTML من المستخدم).
 */
class LetterBody
{
    public static function render(?string $text, string $tableClass = 'letter-table'): HtmlString
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
        $html = '';
        $buffer = [];
        $table = [];

        $flushPara = function () use (&$buffer, &$html) {
            if ($buffer) {
                $html .= '<p>'.implode('<br>', array_map('e', $buffer)).'</p>';
                $buffer = [];
            }
        };
        $flushTable = function () use (&$table, &$html, $tableClass) {
            if (! $table) {
                return;
            }
            $rows = array_values(array_filter($table, fn ($r) => ! preg_match('/^\|?[\s:\-|]+\|?$/u', $r)));
            $cells = fn ($r) => array_map('trim', explode('|', trim(trim($r), '|')));
            $out = '<table class="'.e($tableClass).'"><thead><tr>';
            foreach ($cells(array_shift($rows) ?? '') as $c) {
                $out .= '<th>'.e($c).'</th>';
            }
            $out .= '</tr></thead><tbody>';
            foreach ($rows as $r) {
                $out .= '<tr>';
                foreach ($cells($r) as $c) {
                    $out .= '<td>'.e($c).'</td>';
                }
                $out .= '</tr>';
            }
            $html .= $out.'</tbody></table>';
            $table = [];
        };

        foreach (explode("\n", $text) as $line) {
            if (str_starts_with(ltrim($line), '|')) {
                $flushPara();
                $table[] = $line;

                continue;
            }
            $flushTable();
            if (trim($line) === '') {
                $flushPara();
            } else {
                $buffer[] = $line;
            }
        }
        $flushTable();
        $flushPara();

        return new HtmlString($html);
    }
}
