<?php

namespace App\Http;

use App\Models\Sheet;
use Framework\Http\HttpException;
use Framework\Http\UploadedFile;

/**
 * Súbory s notami odoslané formulárom piesne: kontrola a uloženie.
 * Vytvorené s pomocou AI (Claude).
 */
class SheetUpload
{
    /** @var UploadedFile[] */
    private array $files = [];

    /**
     * Pole formulára s viacerými súbormi (name="sheets[]") má v $_FILES tvar name[0], name[1]...
     * Trieda UploadedFile pracuje s jedným súborom, preto sa pole najprv rozdelí.
     */
    public function __construct(string $field)
    {
        $data = $_FILES[$field] ?? null;
        if ($data === null || !is_array($data['name'])) {
            return;
        }
        foreach ($data['name'] as $i => $name) {
            // formulár bez vybraného súboru pošle jednu prázdnu položku
            if ($data['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            // údaje jedného súboru v tvare, aký čaká trieda UploadedFile
            $file = [
                'name' => $name,
                'type' => $data['type'][$i],
                'size' => $data['size'][$i],
                'tmp_name' => $data['tmp_name'][$i],
                'error' => $data['error'][$i],
            ];
            $this->files[] = new UploadedFile($file);
        }
    }

    /**
     * Skontroluje počet, veľkosť a typ súborov.
     * @param int $existing počet nôt, ktoré už pieseň má
     * @return string[] chybové hlášky
     */
    public function validate(int $existing): array
    {
        $errors = [];
        if (count($this->files) > 0 && $existing + count($this->files) > Sheet::MAX_FILES) {
            $errors[] = 'Pieseň môže mať najviac ' . Sheet::MAX_FILES . ' súborov s notami.';
        }
        foreach ($this->files as $file) {
            $label = 'Súbor „' . $file->getName() . '“';
            if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getSize() > Sheet::MAX_SIZE) {
                $errors[] = $label . ' je väčší ako ' . Sheet::MAX_SIZE / 1024 / 1024 . ' MB.';
            } elseif (!$file->isOk()) {
                $errors[] = $label . ' sa nepodarilo nahrať.';
            } elseif (self::detectType($file) === null) {
                $errors[] = $label . ' nie je obrázok PNG alebo JPG.';
            }
        }
        return $errors;
    }

    /** Uloží súbory na disk a vytvorí k nim záznamy v databáze. Volá sa až po úspešnej kontrole. */
    public function store(int $songId): void
    {
        foreach ($this->files as $file) {
            $type = self::detectType($file);
            $extension = Sheet::TYPES[$type];
            // názov na disku je náhodný, takže názov od používateľa neovplyvní cestu k súboru
            $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
            // názov pre používateľa: pôvodný bez prípony, skrátený na 90 znakov
            $name = pathinfo($file->getName(), PATHINFO_FILENAME);
            $name = mb_substr($name, 0, 90);

            $sheet = new Sheet();
            $sheet->setSongId($songId);
            $sheet->setName($name . '.' . $extension);
            $sheet->setStoredName($storedName);
            $sheet->setType($type);

            if (!$file->store($sheet->getPath())) {
                throw new HttpException(500, 'Súbor sa nepodarilo uložiť.');
            }
            $sheet->save();
        }
    }

    /** Skutočný typ podľa obsahu súboru (prípona aj typ z prehliadača sa dajú sfalšovať), null = nepovolený. */
    private static function detectType(UploadedFile $file): ?string
    {
        $info = @getimagesize($file->getFileTempPath());
        $type = $info['mime'] ?? '';
        if (isset(Sheet::TYPES[$type])) {
            return $type;
        }
        return null;
    }
}
