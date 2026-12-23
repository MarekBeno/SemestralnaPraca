<?php

namespace App\Http;

use Framework\Http\Responses\Response;

/**
 * Odpoveď, ktorá pošle tabuľku ako súbor CSV na stiahnutie.
 */
class CsvResponse extends Response
{
    /** @param array[] $rows riadky tabuľky, prvý je hlavička */
    public function __construct(private string $name, private array $rows)
    {
    }

    protected function generate(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($this->name));

        $output = fopen('php://output', 'w');
        // značka BOM: Excel podľa nej zistí kódovanie UTF-8 a zobrazí správne diakritiku
        fwrite($output, "\u{FEFF}");
        foreach ($this->rows as $row) {
            // slovenský Excel oddeľuje stĺpce bodkočiarkou
            fputcsv($output, array_map(self::escapeFormula(...), $row), ';', '"', '');
        }
        fclose($output);
    }

    /** Text začínajúci znakom = + - @ by Excel spustil ako vzorec, apostrof z neho spraví obyčajný text. */
    private static function escapeFormula(mixed $value): string
    {
        $text = (string)$value;
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }
}
