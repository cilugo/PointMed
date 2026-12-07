<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * 07/12/2026 — o site no ar passou do MySQL (Aiven, plano grátis encerrado
 * em 21/12/2026) para o PostgreSQL grátis do Aiven.
 *
 * As migrations antigas têm alguns comandos que só o MySQL entende
 * (ALTER ... MODIFY ENUM, UPDATE ... JOIN, coluna virtual). Cada uma ganhou
 * um "if (Postgres::ativo())" com o comando equivalente. No MySQL/MariaDB
 * (XAMPP) nada mudou: o comando antigo continua rodando igual.
 */
class Postgres
{
    public static function ativo(): bool
    {
        return DB::getDriverName() === 'pgsql';
    }

    /**
     * No PostgreSQL, o ->enum() do Laravel vira um texto com a trava
     * CHECK "<tabela>_<coluna>_check". Trocar os valores aceitos é trocar
     * essa trava (o equivalente do "MODIFY coluna ENUM(...)" do MySQL).
     */
    public static function trocarEnum(string $tabela, string $coluna, array $valores, ?string $padrao = null): void
    {
        $trava = "{$tabela}_{$coluna}_check";
        $lista = implode(', ', array_map(fn ($v) => "'".str_replace("'", "''", $v)."'", $valores));

        DB::statement("ALTER TABLE {$tabela} DROP CONSTRAINT IF EXISTS {$trava}");
        DB::statement("ALTER TABLE {$tabela} ADD CONSTRAINT {$trava} CHECK ({$coluna} IN ({$lista}))");

        if ($padrao !== null) {
            DB::statement("ALTER TABLE {$tabela} ALTER COLUMN {$coluna} SET DEFAULT '{$padrao}'");
        }
    }
}
