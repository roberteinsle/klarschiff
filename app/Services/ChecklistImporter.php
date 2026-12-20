<?php

namespace App\Services;

use App\Models\ChecklistItem;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Reads a checklist from a plain text file, or from a ZIP archive with a
 * text file plus photos. Format, one point per line:
 *
 *   # Küche                                  starts a section
 *   Arbeitsflächen abwischen                 a point
 *   Besteck einräumen | Wie auf dem Foto | foto: besteck.jpg
 *   Bad fotografieren | foto nötig           the cleaner has to take a photo
 *   Böden wischen | 15 min                   guide time in minutes
 *   Fußleisten abstauben | alle 5            only every 5th cleaning
 *   Waschmaschine starten | erinnerung 90 min: Wäsche in den Trockner
 *                                            reminder 90 minutes after ticking
 *   Waschmaschine starten | zuerst           later points stay locked until this one is done
 *   Ladekabel vorhanden | mangel             the cleaner can report a defect right here
 *   // comment                               ignored
 *
 * Only reads, never writes: storing happens in ChecklistService::import().
 * format() writes points back in this format (photos excepted).
 */
class ChecklistImporter
{
    /**
     * @return list<array{section: ?string, title: string, hint: ?string, requires_photo: bool, target_minutes: ?int, repeat_every: ?int, blocks_following: bool, allows_defect: bool, reminder_minutes: ?int, reminder_text: ?string, photo: ?string}>
     */
    public function fromFile(string $path, string $originalName): array
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($extension === 'zip') {
            return $this->fromZip($path);
        }

        $text = (string) file_get_contents($path, length: 1024 * 1024);

        return $this->parse($text, []);
    }

    /**
     * @return list<array{section: ?string, title: string, hint: ?string, requires_photo: bool, target_minutes: ?int, repeat_every: ?int, blocks_following: bool, allows_defect: bool, reminder_minutes: ?int, reminder_text: ?string, photo: ?string}>
     */
    public function fromZip(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw $this->error(__('Die ZIP-Datei lässt sich nicht öffnen.'));
        }

        try {
            if ($zip->numFiles > (int) config('klarschiff.checklists.import_max_files')) {
                throw $this->error(__('Die ZIP-Datei enthält zu viele Dateien.'));
            }

            $maxTotal = (int) config('klarschiff.checklists.import_max_kb') * 1024;
            $maxPhoto = (int) config('klarschiff.checklists.max_kb') * 1024;
            $total = 0;
            $text = null;
            $photos = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || str_ends_with($stat['name'], '/')) {
                    continue;
                }

                // Only the file name counts; folders inside the archive are ignored.
                $name = basename(str_replace('\\', '/', $stat['name']));
                if ($name === '' || str_starts_with($name, '.') || str_starts_with($stat['name'], '__MACOSX')) {
                    continue;
                }

                $total += $stat['size'];
                if ($total > $maxTotal) {
                    throw $this->error(__('Die ZIP-Datei ist entpackt zu groß.'));
                }

                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

                if (in_array($extension, ['txt', 'md'], true)) {
                    if ($text !== null) {
                        throw $this->error(__('Die ZIP-Datei darf nur eine Textdatei enthalten.'));
                    }
                    $text = $this->read($zip, $i, 1024 * 1024);
                } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    if ($stat['size'] > $maxPhoto) {
                        throw $this->error(__('Das Foto :name ist zu groß.', ['name' => $name]));
                    }
                    $photos[mb_strtolower($name)] = $this->read($zip, $i, $maxPhoto);
                }
            }
        } finally {
            $zip->close();
        }

        if ($text === null) {
            throw $this->error(__('In der ZIP-Datei fehlt die Textdatei mit den Punkten.'));
        }

        return $this->parse($text, $photos);
    }

    /**
     * @param  array<string, string>  $photos  lower-case file name => bytes
     * @return list<array{section: ?string, title: string, hint: ?string, requires_photo: bool, target_minutes: ?int, repeat_every: ?int, blocks_following: bool, allows_defect: bool, reminder_minutes: ?int, reminder_text: ?string, photo: ?string}>
     */
    public function parse(string $text, array $photos): array
    {
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        // Strip a byte order mark.
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;

        $rows = [];
        $section = null;

        foreach (preg_split('/\R/u', $text) ?: [] as $number => $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '//')) {
                continue;
            }

            if (str_starts_with($line, '#')) {
                $section = trim(ltrim($line, '#')) ?: null;

                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            $title = ltrim(array_shift($parts), "-*• \t");
            $hints = [];
            $photo = null;
            $requiresPhoto = false;
            $minutes = null;
            $repeat = null;
            $reminderMinutes = null;
            $reminderText = null;
            $blocks = false;
            $defect = false;

            foreach ($parts as $part) {
                if (preg_match('/^foto\s*:\s*(.+)$/iu', $part, $match)) {
                    $name = mb_strtolower(basename(trim($match[1])));
                    if (! array_key_exists($name, $photos)) {
                        throw $this->error(__('Zeile :line: Das Foto :name fehlt in der ZIP-Datei.', ['line' => $number + 1, 'name' => trim($match[1])]));
                    }
                    $photo = $photos[$name];
                } elseif (preg_match('/^(\d{1,3})\s*(min|min\.|minuten)$/iu', $part, $match)) {
                    $minutes = (int) $match[1];
                } elseif (preg_match('/^erinnerung\s+(\d{1,3})\s*(?:min|min\.|minuten)\s*(?::\s*(.*))?$/iu', $part, $match)) {
                    $reminderMinutes = (int) $match[1];
                    $reminderText = isset($match[2]) && trim($match[2]) !== '' ? trim($match[2]) : null;
                } elseif (preg_match('/^(?:alle|jede)\s+(\d{1,3})\.?(?:\s*(?:reinigungen|reinigung|mal))?$/iu', $part, $match)) {
                    $repeat = (int) $match[1];
                } elseif (preg_match('/^(zuerst|zuerst\s+erledigen|stopp|sperrt)$/iu', $part)) {
                    $blocks = true;
                } elseif (preg_match('/^(mangel|mängel|mangel\s+melden|mängel\s+möglich|mangel\s+möglich|fehlmenge)$/iu', $part)) {
                    $defect = true;
                } elseif (preg_match('/^(foto\s*nötig|foto\s*pflicht|fotopflicht)$/iu', $part)) {
                    $requiresPhoto = true;
                } elseif ($part !== '') {
                    $hints[] = $part;
                }
            }

            if ($title === '') {
                throw $this->error(__('Zeile :line hat keinen Text.', ['line' => $number + 1]));
            }

            $rows[] = [
                'section' => $section,
                'title' => $title,
                'hint' => $hints === [] ? null : implode("\n", $hints),
                'requires_photo' => $requiresPhoto,
                'target_minutes' => $minutes,
                'repeat_every' => $repeat,
                'reminder_minutes' => $reminderMinutes,
                'reminder_text' => $reminderText,
                'blocks_following' => $blocks,
                'allows_defect' => $defect,
                'photo' => $photo,
            ];
        }

        if ($rows === []) {
            throw $this->error(__('Die Datei enthält keine Punkte.'));
        }

        if (count($rows) > (int) config('klarschiff.checklists.import_max_items')) {
            throw $this->error(__('Die Datei enthält zu viele Punkte (höchstens :max).', ['max' => config('klarschiff.checklists.import_max_items')]));
        }

        return $rows;
    }

    /**
     * Writes points in the import format, so parse() reads them back the same way.
     * Reference photos are left out (they stay with the point, see ChecklistService::replace()).
     *
     * @param  iterable<ChecklistItem>  $items  in order
     */
    public function format(iterable $items): string
    {
        $lines = [];
        $section = null;

        foreach ($items as $item) {
            if ($item->section !== $section) {
                $section = $item->section;
                $lines[] = $lines === [] ? '# '.($section ?? '') : "\n# ".($section ?? '');
            }

            $parts = [str_replace('|', '/', $item->title)];
            foreach (preg_split('/\R/u', (string) $item->hint) ?: [] as $hint) {
                if (trim($hint) !== '') {
                    $parts[] = trim(str_replace('|', '/', $hint));
                }
            }
            if ($item->requires_photo) {
                $parts[] = 'foto nötig';
            }
            if ($item->target_minutes !== null) {
                $parts[] = $item->target_minutes.' min';
            }
            if ($item->repeat_every !== null) {
                $parts[] = 'alle '.$item->repeat_every;
            }
            if ($item->reminder_minutes !== null) {
                $parts[] = 'erinnerung '.$item->reminder_minutes.' min'.($item->reminder_text !== null ? ': '.$item->reminder_text : '');
            }
            if ($item->blocks_following) {
                $parts[] = 'zuerst';
            }
            if ($item->allows_defect) {
                $parts[] = 'mangel';
            }

            $lines[] = implode(' | ', $parts);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Reads one entry, never more than $limit bytes (the size in the archive header can lie).
     */
    private function read(ZipArchive $zip, int $index, int $limit): string
    {
        $stream = $zip->getStreamIndex($index);
        if ($stream === false) {
            throw $this->error(__('Die ZIP-Datei ist beschädigt.'));
        }

        $bytes = stream_get_contents($stream, $limit + 1);
        fclose($stream);

        if ($bytes === false || strlen($bytes) > $limit) {
            throw $this->error(__('Eine Datei in der ZIP-Datei ist zu groß.'));
        }

        return $bytes;
    }

    private function error(string $message): ValidationException
    {
        return ValidationException::withMessages(['file' => $message]);
    }
}
