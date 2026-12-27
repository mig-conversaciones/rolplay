<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Model;

/** Antes se guardaba el texto ya codificado como HTML (&amp;amp;, &amp;quot;). Ahora se escapa solo al mostrarlo. */
final class EncodedTextRepair extends Model
{
    private const array COLUMNS = [
        'users' => ['name', 'ficha', 'programa'],
        'scenarios' => ['title', 'description'],
        'routes' => ['name', 'description'],
        'programs' => ['title', 'codigo_programa', 'competencias_text', 'perfil_egreso_text'],
        'achievements' => ['name', 'description'],
        'notifications' => ['title', 'message'],
    ];

    /** @return list<array{table: string, column: string, id: int, before: string, after: string}> */
    public function find(): array
    {
        $found = [];
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                foreach ($this->fetchAll("SELECT id, `{$column}` AS value FROM `{$table}` WHERE `{$column}` LIKE '%&%;%' ORDER BY id") as $row) {
                    $before = (string) $row['value'];
                    $after = self::decodeText($before);
                    if ($after !== $before) {
                        $found[] = ['table' => $table, 'column' => $column, 'id' => (int) $row['id'], 'before' => $before, 'after' => $after];
                    }
                }
            }
        }

        return $found;
    }

    public function apply(): int
    {
        return Database::transaction(function (): int {
            $found = $this->find();
            foreach ($found as $item) {
                $this->query("UPDATE `{$item['table']}` SET `{$item['column']}` = :value WHERE id = :id", ['value' => $item['after'], 'id' => $item['id']]);
            }

            return count($found);
        });
    }

    /** Cada edición volvía a codificar el texto, así que puede haber varias capas. */
    public static function decodeText(string $text): string
    {
        for ($i = 0; $i < 10; $i++) {
            $decoded = htmlspecialchars_decode($text, ENT_QUOTES | ENT_HTML5);
            $decoded = str_replace(['&#039;', '&#39;'], "'", $decoded);
            if ($decoded === $text) {
                break;
            }
            $text = $decoded;
        }

        return $text;
    }
}
