<?php

namespace GlpiPlugin\Qualidade360;

use Session;

/** Seção "Qualidade 360" do menu lateral e endereços dos recursos do plugin. */
class Menu
{
    public const SECTOR = 'qualidade360';

    public static function e(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    public static function url(string $path): string
    {
        global $CFG_GLPI;
        return $CFG_GLPI['root_doc'] . '/plugins/qualidade360' . $path;
    }

    /** Endereço relativo, como o menu do GLPI espera. */
    public static function page(string $path): string
    {
        return '/plugins/qualidade360' . $path;
    }

    /** Telas do plugin conforme os direitos: viram as abas no topo de cada tela (não ficam na coluna lateral). */
    public static function screens(): array
    {
        if (!Access::canView()) {
            return [];
        }
        $items = [
            'painel' => ['title' => 'Painel', 'page' => self::page('/front/painel.php'), 'icon' => 'ti ti-layout-dashboard'],
            'documentos' => ['title' => 'Documentos', 'page' => self::page('/front/documentos.php'), 'icon' => 'ti ti-files'],
            'leituras' => ['title' => 'Minhas leituras', 'page' => self::page('/front/leituras.php'), 'icon' => 'ti ti-eye-check'],
        ];
        $items['auditorias'] = ['title' => 'Auditorias', 'page' => self::page('/front/auditorias.php'), 'icon' => 'ti ti-clipboard-check'];
        $items['naoconformidades'] = ['title' => 'Não conformidades', 'page' => self::page('/front/naoconformidades.php'), 'icon' => 'ti ti-alert-octagon'];
        $items['riscos'] = ['title' => 'Riscos', 'page' => self::page('/front/riscos.php'), 'icon' => 'ti ti-shield-exclamation'];
        $items['indicadores'] = ['title' => 'Indicadores', 'page' => self::page('/front/indicadores.php'), 'icon' => 'ti ti-chart-line'];
        $items['normas'] = ['title' => 'Normas', 'page' => self::page('/front/normas.php'), 'icon' => 'ti ti-certificate'];
        if (Access::canAll()) {
            $items['ciencia'] = ['title' => 'Controle de ciência', 'page' => self::page('/front/ciencia.php'), 'icon' => 'ti ti-checklist'];
        }
        if (Access::canConfig() || Access::canAll()) {
            $items['distribuicao'] = ['title' => 'Distribuição', 'page' => self::page('/front/distribuicao.php'), 'icon' => 'ti ti-send'];
            $items['processos'] = ['title' => 'Processos e áreas', 'page' => self::page('/front/processos.php'), 'icon' => 'ti ti-sitemap'];
        }
        if (Access::canConfig()) {
            $items['importacao'] = ['title' => 'Importação', 'page' => self::page('/front/importacao.php'), 'icon' => 'ti ti-file-import'];
        }
        return $items;
    }

    /** Coluna lateral do GLPI: só uma entrada (o painel); as demais telas são abas dentro da tela. */
    public static function content(): array
    {
        $screens = self::screens();
        return $screens ? ['painel' => $screens['painel'] + ['links' => ['search' => self::page('/front/documentos.php')]]] : [];
    }

    public static function header(string $title, string $item): void
    {
        \Html::header($title, '', self::SECTOR, $item);
    }

    public static function footer(): void
    {
        \Html::footer();
    }

    /** Página protegida: exige login e o direito (e, se pedido, um bit extra). */
    public static function guard(int $bit = READ): void
    {
        Session::checkLoginUser();
        if (!Access::canView() || !Access::has($bit)) {
            throw new \Glpi\Exception\Http\AccessDeniedHttpException();
        }
    }

    /** Moldura de uma tela React: cabeçalho do GLPI, contêiner da ilha e os arquivos do build. */
    public static function island(string $title, string $item, string $id, array $data = []): void
    {
        \Html::requireJs('charts'); // o ECharts é o do próprio GLPI
        self::header($title, $item);
        $attrs = '';
        global $CFG_GLPI;
        $root = $CFG_GLPI['root_doc'];
        $nav = [];
        foreach (self::screens() as $key => $screen) {
            $nav[] = ['key' => $key, 'label' => $screen['title'], 'icon' => $screen['icon'], 'url' => $root . $screen['page']];
        }
        foreach (['endpoint' => self::url('/front/api.php'), 'nav' => json_encode($nav, JSON_UNESCAPED_UNICODE), 'active' => $item] + $data as $key => $value) {
            $attrs .= ' data-' . $key . "='" . self::e((string) $value) . "'";
        }
        echo "<div id='" . self::e($id) . "'$attrs></div>";
        echo Asset::tags();
        self::footer();
    }
}
