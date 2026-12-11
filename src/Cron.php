<?php

namespace GlpiPlugin\Qualidade360;

use CronTask;

/** Rotina diária: relê o ambiente e atualiza os avisos de revisão e ciência no Escalations. */
class Cron
{
    public static function cronInfo($name)
    {
        return $name === 'qualidade360daily' ? ['description' => 'Qualidade 360: revisões a vencer, ciência pendente e leitura do ambiente'] : [];
    }

    public static function cronQualidade360daily(CronTask $task): int
    {
        try {
            Environment::read();
            Content::reindexPending();
            if (KbSync::available() && Settings::get('kb_auto', '1') === '1') {
                KbSync::sync(0, 120); // um artigo por documento vigente na base da Central de Ajuda
            }
            $n = Escalate::syncAll() + Sgs::syncAll();
            $task->addVolume($n);
        } catch (\Throwable $e) {
            \Toolbox::logInFile('qualidade360', 'Cron: ' . $e->getMessage() . "\n");
            return -1;
        }
        return 1;
    }
}
