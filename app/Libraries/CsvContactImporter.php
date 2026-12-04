<?php

namespace App\Libraries;

use App\Models\EmailContactModel;

/**
 * Importa contactos desde un CSV con auto-detección de separador y BOM.
 *
 * Reglas:
 * - Separador: detecta entre `,`, `;`, `|` por frecuencia en la primera línea.
 * - Encoding: strippea BOM UTF-8 si está presente.
 * - Header obligatorio en la primera fila. Soporta aliases en español/inglés.
 * - Email obligatorio y RFC-válido. Lowercase + trim.
 * - Empresa: mb_strtoupper UTF-8 (consistente con Clientes).
 * - Duplicados (email ya existe): saltar y reportar — no bloquea la carga.
 */
class CsvContactImporter
{
    private const ALIASES = [
        'email'   => ['email', 'correo', 'e-mail', 'mail', 'correo electrónico'],
        'name'    => ['name', 'nombre', 'nombres'],
        'company' => ['company', 'empresa', 'organización', 'organizacion'],
        'notes'   => ['notes', 'notas', 'observaciones', 'comentarios'],
    ];

    private const SUPPORTED_DELIMITERS = [',', ';', '|', "\t"];

    /**
     * Resultado: ['imported' => int, 'duplicates' => int, 'invalid' => array, 'total' => int]
     */
    public function import(string $absoluteFilePath, ?int $importedByUserId = null): array
    {
        $imported   = 0;
        $duplicates = 0;
        $invalid    = []; // [['line' => int, 'email' => string, 'reason' => string]]

        $fh = @fopen($absoluteFilePath, 'rb');
        if (! $fh) {
            throw new \RuntimeException('No se pudo abrir el archivo CSV.');
        }

        // Lee primera línea cruda para detectar separador y stripear BOM.
        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            throw new \RuntimeException('El archivo CSV está vacío.');
        }
        $firstLine = $this->stripBom($firstLine);
        $delimiter = $this->detectDelimiter($firstLine);

        // Reabrir el archivo para leer correctamente con fgetcsv y el delim detectado.
        rewind($fh);
        // Saltar BOM si lo había.
        $firstByte = fread($fh, 3);
        if ($firstByte !== "\xEF\xBB\xBF") {
            rewind($fh);
        }

        $header = fgetcsv($fh, 0, $delimiter);
        if (! $header) {
            fclose($fh);
            throw new \RuntimeException('No se pudo leer la cabecera del CSV.');
        }

        $columnMap = $this->mapHeader($header);
        if (! isset($columnMap['email'])) {
            fclose($fh);
            throw new \RuntimeException('La cabecera del CSV debe incluir una columna de email (alias permitidos: email, correo, e-mail, mail).');
        }

        $contactModel = new EmailContactModel();
        $now = date('Y-m-d H:i:s');
        $lineNumber = 1; // header

        while (($row = fgetcsv($fh, 0, $delimiter)) !== false) {
            $lineNumber++;
            // Saltar líneas completamente vacías.
            if (count(array_filter($row, fn($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                continue;
            }

            $email   = strtolower(trim((string) ($row[$columnMap['email']] ?? '')));
            $name    = isset($columnMap['name'])    ? trim((string) ($row[$columnMap['name']]    ?? '')) : '';
            $company = isset($columnMap['company']) ? trim((string) ($row[$columnMap['company']] ?? '')) : '';
            $notes   = isset($columnMap['notes'])   ? trim((string) ($row[$columnMap['notes']]   ?? '')) : '';

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalid[] = ['line' => $lineNumber, 'email' => $email, 'reason' => 'Email vacío o inválido'];
                continue;
            }
            if (mb_strlen($email) > 190) {
                $invalid[] = ['line' => $lineNumber, 'email' => $email, 'reason' => 'Email excede 190 caracteres'];
                continue;
            }

            // Normalizar empresa a uppercase (consistencia con clientes).
            if ($company !== '' && function_exists('mb_strtoupper')) {
                $company = mb_strtoupper($company, 'UTF-8');
            } elseif ($company !== '') {
                $company = strtoupper($company);
            }

            // Duplicado (email único) → skip.
            if ($contactModel->findByEmail($email)) {
                $duplicates++;
                continue;
            }

            try {
                $contactModel->insert([
                    'email'       => $email,
                    'name'        => $name !== '' ? $name : null,
                    'company'     => $company !== '' ? $company : null,
                    'notes'       => $notes !== '' ? $notes : null,
                    'source'      => 'csv',
                    'subscribed'  => 1,
                    'imported_by' => $importedByUserId,
                    'imported_at' => $now,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                $invalid[] = ['line' => $lineNumber, 'email' => $email, 'reason' => 'Error BD: ' . $e->getMessage()];
            }
        }

        fclose($fh);

        return [
            'imported'   => $imported,
            'duplicates' => $duplicates,
            'invalid'    => $invalid,
            'total'      => $lineNumber - 1,
        ];
    }

    private function stripBom(string $text): string
    {
        if (substr($text, 0, 3) === "\xEF\xBB\xBF") {
            return substr($text, 3);
        }
        return $text;
    }

    private function detectDelimiter(string $line): string
    {
        $counts = [];
        foreach (self::SUPPORTED_DELIMITERS as $delim) {
            $counts[$delim] = substr_count($line, $delim);
        }
        arsort($counts);
        $top = array_key_first($counts);
        return $counts[$top] > 0 ? $top : ',';
    }

    /**
     * Devuelve mapping ['email' => 0, 'name' => 1, ...] según los headers presentes.
     */
    private function mapHeader(array $header): array
    {
        $map = [];
        foreach ($header as $index => $rawName) {
            $name = strtolower(trim((string) $rawName));
            $name = $this->stripBom($name);
            foreach (self::ALIASES as $canonical => $aliases) {
                if (in_array($name, $aliases, true)) {
                    $map[$canonical] = $index;
                    break;
                }
            }
        }
        return $map;
    }
}
