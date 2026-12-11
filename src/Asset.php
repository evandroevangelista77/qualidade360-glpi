<?php

namespace GlpiPlugin\Qualidade360;

/** Carrega o build do Vite (public/dist) pelo manifest. Em produção não há Node: os arquivos vão prontos no plugin. */
class Asset
{
    public static function tags(string $entry = 'frontend/main.tsx'): string
    {
        $manifest = json_decode((string) @file_get_contents(dirname(__DIR__) . '/public/dist/.vite/manifest.json'), true);
        $item = $manifest[$entry] ?? null;
        if (!$item) {
            return "<div class='alert alert-danger'>A interface não foi compilada (public/dist). Rode <code>npm run build</code> e publique o plugin de novo.</div>";
        }
        $url = fn (string $file) => Menu::e(Menu::url('/dist/' . $file));
        $html = '';
        foreach ($item['css'] ?? [] as $css) {
            $html .= "<link rel='stylesheet' href='" . $url($css) . "'>";
        }
        return $html . "<script type='module' src='" . $url($item['file']) . "'></script>";
    }
}
