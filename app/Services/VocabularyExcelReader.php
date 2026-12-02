<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Shuchkin\SimpleXLSX;
use ZipArchive;

class VocabularyExcelReader
{
    public function read(string $path): array
    {
        try {
            return $this->parse($path);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $this->fail('Không đọc được cấu trúc workbook. Hãy mở bằng Excel và lưu lại thành .xlsx.');
        }
    }

    private function parse(string $path): array
    {
        $this->guardArchive($path);
        $xlsx = SimpleXLSX::parseFile($path);
        if (!$xlsx) $this->fail('Không đọc được file Excel. Hãy lưu lại dưới định dạng .xlsx.');
        // XLSX permits workbooks without a styles part; rowsEx needs a default format.
        if (!$xlsx->cellFormats) $xlsx->cellFormats = [['format' => '', 'align' => false]];
        $words = []; $errors = []; $warnings = []; $sheets = []; $total = 0;
        foreach ($xlsx->sheetNames() as $index => $name) {
            [$columns, $rows] = $xlsx->dimension($index);
            if ($columns > 100 || $rows > 10000) $this->fail('Mỗi sheet chỉ hỗ trợ tối đa 100 cột và 10.000 dòng.');
            $mapping = null; $sheetCount = 0;
            foreach ($xlsx->readRowsEx($index) as $offset => $cells) {
                if ($mapping === null) {
                    if ($offset >= 20) break;
                    $mapping = $this->mapHeaders($cells);
                    continue;
                }
                $values = []; $invalidCell = false;
                foreach ($mapping as $field => $column) {
                    $cell = $cells[$column] ?? [];
                    // Formulas are never evaluated or accepted as vocabulary data.
                    $invalidCell = $invalidCell || !empty($cell['f']) || in_array($cell['type'] ?? '', ['b', 'e'], true);
                    $values[$field] = trim(preg_replace('/\s+/u', ' ', (string) ($cell['value'] ?? '')));
                }
                if (!array_filter($values, function ($value) { return $value !== ''; })) continue;
                $total++; $sheetCount++;
                if ($total > 5000) $this->fail('Mỗi lần nhập hỗ trợ tối đa 5.000 dòng từ vựng.');
                $location = $name.' · dòng '.($offset + 1);
                if ($invalidCell || !$values['word'] || !$values['pinyin'] || !$values['meaning'] ||
                    !preg_match('/\p{Han}/u', $values['word']) || mb_strlen($values['word']) > 100 ||
                    mb_strlen($values['pinyin']) > 150 || mb_strlen($values['meaning']) > 10000) {
                    $errors[] = $location.': cần chữ Hán (tối đa 100 ký tự), Pinyin (150) và nghĩa (10.000), dưới dạng văn bản, không phải công thức.';
                    continue;
                }
                $key = $values['word'];
                if (isset($words[$key])) {
                    $warnings[] = $location.': gộp từ trùng “'.$key.'”; giữ Pinyin ở dòng đầu và bổ sung nghĩa khác nếu có.';
                    if (!in_array($values['meaning'], $words[$key]['meanings'], true)) $words[$key]['meanings'][] = $values['meaning'];
                    continue;
                }
                $words[$key] = ['word' => $key, 'pinyin' => $values['pinyin'], 'meanings' => [$values['meaning']], 'location' => $location];
            }
            $sheets[] = ['name' => $name, 'rows' => $sheetCount, 'recognized' => $mapping !== null];
            if ($mapping === null) $warnings[] = 'Bỏ qua sheet “'.$name.'”: không tìm thấy đủ ba cột từ vựng, Pinyin, nghĩa trong 20 dòng đầu.';
        }
        if (!$words && !$errors) $this->fail('Không tìm thấy từ vựng. Cần các cột TỪ VỰNG, PINYIN, ĐÁP ÁN CHÍNH XÁC (hoặc NGHĨA).');
        return ['words' => array_values($words), 'errors' => $errors, 'warnings' => $warnings, 'sheets' => $sheets, 'total_rows' => $total];
    }

    private function mapHeaders(array $cells): ?array
    {
        $aliases = ['word' => ['tu vung', 'chu han', 'hanzi', 'simplified'], 'pinyin' => ['pinyin', 'phien am'],
            'meaning' => ['dap an chinh xac', 'nghia', 'nghia tieng viet', 'nghia tieng viet (vi)', 'meaning', 'definition vi']];
        $mapping = [];
        foreach ($cells as $column => $cell) {
            $header = strtolower(trim(preg_replace('/\s+/u', ' ', Str::ascii((string) $cell['value']))));
            foreach ($aliases as $field => $names) {
                if (in_array($header, $names, true) && !isset($mapping[$field])) $mapping[$field] = $column;
            }
        }
        return count($mapping) === 3 ? $mapping : null;
    }

    private function guardArchive(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) $this->fail('File không phải workbook .xlsx hợp lệ.');
        try {
            $size = 0;
            if ($zip->numFiles > 1000) $this->fail('Workbook có quá nhiều thành phần.');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $size += $stat['size'];
                if ($size > 20 * 1024 * 1024) $this->fail('Nội dung Excel sau giải nén vượt quá 20 MB.');
                if (substr($stat['name'], -4) === '.xml') {
                    $xml = $zip->getFromIndex($i);
                    if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) $this->fail('Workbook chứa khai báo XML không được hỗ trợ.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function fail(string $message): void
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
