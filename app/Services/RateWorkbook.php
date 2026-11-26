<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use RuntimeException;
use ZipArchive;

class RateWorkbook
{
    public function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Загрузите книгу Excel в формате XLSX.');
        }

        try {
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->part($zip, 'xl/sharedStrings.xml')->getElementsByTagName('si') as $entry) {
                    $strings[] = $this->text($entry);
                }
            }

            $workbook = $this->part($zip, 'xl/workbook.xml');
            $firstSheet = $workbook->getElementsByTagName('sheet')->item(0);
            $relationship = $firstSheet?->getAttribute('r:id');
            $target = null;
            foreach ($this->part($zip, 'xl/_rels/workbook.xml.rels')->getElementsByTagName('Relationship') as $relation) {
                if ($relation->getAttribute('Id') === $relationship && str_ends_with($relation->getAttribute('Type'), '/worksheet')) {
                    $target = $relation->getAttribute('Target');
                    break;
                }
            }

            if (!is_string($target) || !preg_match('~^(?:/xl/)?worksheets/[A-Za-z0-9_.-]+\.xml$~D', $target)) {
                throw new RuntimeException('В книге Excel отсутствует доступный первый лист.');
            }

            $sheet = $this->part($zip, str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target);
            $rows = [];
            foreach ($sheet->getElementsByTagName('row') as $row) {
                $rowNumber = (int) $row->getAttribute('r');
                $values = [];
                foreach ($row->getElementsByTagName('c') as $cell) {
                    if (!preg_match('/^([AB])[1-9][0-9]*$/D', $cell->getAttribute('r'), $column)) {
                        continue;
                    }
                    $value = $cell->getElementsByTagName('v')->item(0)?->textContent ?? '';
                    if ($cell->getElementsByTagName('f')->length) {
                        throw new RuntimeException("Строка {$rowNumber}: замените формулу готовым значением.");
                    }
                    $values[$column[1]] = match ($cell->getAttribute('t')) {
                        's' => $strings[(int) $value] ?? '',
                        'inlineStr' => $this->text($cell),
                        '', 'n', 'str' => $value,
                        default => '—',
                    };
                }
                if (trim($values['A'] ?? '') !== '' || trim($values['B'] ?? '') !== '') {
                    $rows[] = [$rowNumber, trim($values['A'] ?? ''), trim($values['B'] ?? '')];
                }
                if (count($rows) > 200) {
                    throw new RuntimeException('В файле допускается до 200 заполненных строк.');
                }
            }

            if (count($rows) < 2 || mb_strtolower($rows[0][1]) !== 'код' || mb_strtolower($rows[0][2]) !== 'тариф') {
                throw new RuntimeException('Укажите заголовки «Код» и «Тариф» в первых двух столбцах.');
            }

            return array_slice($rows, 1);
        } finally {
            $zip->close();
        }
    }

    public function write(string $path, array $rates): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Не удалось создать книгу Excel.');
        }

        $sheetRows = [['Код', 'Тариф', 'Позиция', 'Единица']];
        foreach ($rates as $rate) {
            $sheetRows[] = [$rate->code, (int) $rate->price, $rate->label, $rate->unit];
        }

        $xml = '';
        foreach ($sheetRows as $index => $row) {
            $number = $index + 1;
            $xml .= '<row r="'.$number.'">';
            foreach ($row as $column => $value) {
                $reference = chr(65 + $column).$number;
                $xml .= is_int($value)
                    ? '<c r="'.$reference.'"><v>'.$value.'</v></c>'
                    : '<c r="'.$reference.'" t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1, 'UTF-8').'</t></is></c>';
            }
            $xml .= '</row>';
        }

        $parts = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Прайс" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="24" customWidth="1"/><col min="3" max="3" width="35" customWidth="1"/></cols><sheetData>'.$xml.'</sheetData></worksheet>',
        ];
        foreach ($parts as $name => $part) {
            $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8"?>'.$part);
        }

        if (!$zip->close()) {
            throw new RuntimeException('Не удалось записать книгу Excel.');
        }
    }

    private function part(ZipArchive $zip, string $name): DOMDocument
    {
        $entry = $zip->statName($name);
        if (!$entry || $entry['size'] > 2_000_000) {
            throw new RuntimeException('Лист отсутствует или превышает допустимый размер.');
        }
        $xml = $zip->getFromName($name, 2_000_001);
        $document = new DOMDocument;
        if (!$xml || preg_match('/<!DOCTYPE|<!ENTITY/i', $xml) || !@$document->loadXML($xml, LIBXML_NONET) || $document->doctype) {
            throw new RuntimeException('Файл XLSX повреждён.');
        }

        return $document;
    }

    private function text(DOMElement $element): string
    {
        $text = '';
        foreach ($element->getElementsByTagName('t') as $node) {
            $text .= $node->textContent;
        }

        return $text;
    }
}
