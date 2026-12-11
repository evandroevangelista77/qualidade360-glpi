<?php

namespace GlpiPlugin\Qualidade360;

/** Pequenos formatadores comuns: nome de usuário, avatar e datas. */
class Ui
{
    private static array $names = [];

    public static function userName(int $id): string
    {
        if (!$id) {
            return '';
        }
        return self::$names[$id] ??= (string) (\getUserName($id) ?: '');
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last);
    }

    /** Pessoa para os avatares do React: nome, iniciais e matiz estável. */
    public static function person(int $id): ?array
    {
        $name = self::userName($id);
        if (!$id || $name === '') {
            return null;
        }
        return ['name' => $name, 'initials' => self::initials($name), 'hue' => abs(crc32($name)) % 360];
    }

    public static function date(?string $iso): string
    {
        return $iso ? date('d/m/Y', strtotime($iso)) : '—';
    }

    public static function dateTime(?string $iso): string
    {
        return $iso ? date('d/m/Y H:i', strtotime($iso)) : '—';
    }

    public static function options(array $map): array
    {
        return array_map(fn ($k, $v) => ['value' => (string) $k, 'label' => (string) (is_array($v) ? $v[0] : $v)], array_keys($map), array_values($map));
    }
}
