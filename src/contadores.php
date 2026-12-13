<?php

declare(strict_types=1);

use App\Auth;
use App\Database;

require __DIR__ . '/bootstrap.php';

Auth::requireRole(['administrador', 'tecnico']);

$pageTitle = 'Contadores';
$pageSubtitle = 'Cadastro, cadeia de substituição e histórico de medição.';
$active = 'contadores.php';

$unidadeFiltro = input_int('unidade');
$apenasSubstituidos = isset($_GET['substituidos']);

$sql = "SELECT c.*, u.codigo AS unidade_codigo, u.designacao AS unidade_designacao,
               a.numero_serie AS serie_anterior,
               (SELECT l.valor FROM leituras l
                 WHERE l.contador_id = c.id AND l.estado <> 'corrigida'
                 ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_leitura,
               (SELECT l.data_leitura FROM leituras l
                 WHERE l.contador_id = c.id AND l.estado <> 'corrigida'
                 ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_data,
               (SELECT COUNT(*) FROM leituras l WHERE l.contador_id = c.id) AS total_leituras
          FROM contadores c
          JOIN unidades u ON u.id = c.unidade_id
          LEFT JOIN contadores a ON a.id = c.contador_anterior_id
         WHERE 1 = 1";
$params = [];

if ($unidadeFiltro > 0) {
    $sql .= ' AND c.unidade_id = :unidade';
    $params['unidade'] = $unidadeFiltro;
}

if ($apenasSubstituidos) {
    $sql .= " AND c.estado = 'substituido'";
}

$sql .= " ORDER BY c.estado = 'ativo' DESC, u.codigo, c.data_instalacao DESC, c.id DESC";

$contadores = Database::fetchAll($sql, $params);
$unidades = Database::fetchAll('SELECT * FROM unidades ORDER BY codigo');

$ativos = Database::fetchAll(
    "SELECT c.*, u.codigo AS unidade_codigo,
            (SELECT l.valor FROM leituras l
              WHERE l.contador_id = c.id AND l.estado <> 'corrigida'
              ORDER BY l.data_leitura DESC, l.id DESC LIMIT 1) AS ultima_leitura
       FROM contadores c
       JOIN unidades u ON u.id = c.unidade_id
      WHERE c.estado = 'ativo'
      ORDER BY u.codigo"
);

$unidadesSemContador = Database::fetchAll(
    "SELECT u.* FROM unidades u
      WHERE u.ativo = 1
        AND NOT EXISTS (SELECT 1 FROM contadores c WHERE c.unidade_id = u.id AND c.estado = 'ativo')
      ORDER BY u.codigo"
);

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Contadores</h2>
        <p>Cada unidade tem um contador activo. A substituição regista a leitura final do antigo e a inicial do novo, mantendo a cadeia (RN-05).</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--secondary btn--sm" href="/leituras.php">Registar leitura</a>
        <a class="btn btn--ghost btn--sm" href="/unidades.php">Unidades</a>
    </div>
</div>

<div class="grid grid--form">
    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Substituir contador</h3>
                    <p>Operação auditada. A leitura final encerra o troço do contador antigo.</p>
                </div>
            </div>
            <div class="card__body">
                <?php if ($ativos === []): ?>
                    <div class="empty-state">
                        <strong>Sem contadores activos</strong>
                        <p>Crie primeiro um contador para uma unidade.</p>
                    </div>
                <?php else: ?>
                    <form method="post" action="/actions/contador_substituir.php" data-once
                          onsubmit="return confirm('Confirmar a substituição do contador? A operação é registada na auditoria.');">
                        <?= csrf_field() ?>
                        <div class="form-grid">
                            <div class="field field--full">
                                <label for="contador_antigo">Contador a substituir *</label>
                                <select id="contador_antigo" name="contador_antigo" required>
                                    <option value="">— Seleccione —</option>
                                    <?php foreach ($ativos as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>">
                                            <?= e((string) $c['unidade_codigo']) ?> · <?= e((string) $c['numero_serie']) ?>
                                            <?= $c['ultima_leitura'] !== null ? ' · última ' . fmt_kwh($c['ultima_leitura']) : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label for="nova_serie">Novo número de série *</label>
                                <input id="nova_serie" name="nova_serie" type="text" maxlength="60" required
                                       placeholder="M-005A">
                            </div>

                            <div class="field">
                                <label for="nova_inicial">Leitura inicial do novo *</label>
                                <input id="nova_inicial" name="nova_inicial" type="number" step="0.01" min="0" required
                                       value="0">
                                <span class="help">Geralmente 0 num contador novo.</span>
                            </div>

                            <div class="field">
                                <label for="leitura_final">Leitura final do antigo *</label>
                                <input id="leitura_final" name="leitura_final" type="number" step="0.01" min="0" required
                                       placeholder="5230.00">
                            </div>

                            <div class="field">
                                <label for="data_substituicao">Data da substituição *</label>
                                <input id="data_substituicao" name="data_substituicao" type="date" required
                                       data-default-today>
                            </div>
                        </div>

                        <div class="form-actions mt-16">
                            <button class="btn btn--warning" type="submit">Substituir contador</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Contadores registados</h3>
                    <p><?= count($contadores) ?> registo(s).</p>
                </div>
                <input class="input" style="max-width:230px" type="search" placeholder="Filtrar…"
                       data-filter-target="#tabela-contadores" aria-label="Filtrar contadores">
            </div>

            <form class="filters card__body" method="get" action="/contadores.php" style="border-bottom:1px solid var(--line)">
                <div class="field">
                    <label for="f-unidade">Unidade</label>
                    <select id="f-unidade" name="unidade">
                        <option value="0">Todas</option>
                        <?php foreach ($unidades as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= $unidadeFiltro === (int) $u['id'] ? 'selected' : '' ?>>
                                <?= e((string) $u['codigo']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field field--inline">
                    <label class="checkbox">
                        <input type="checkbox" name="substituidos" value="1" <?= $apenasSubstituidos ? 'checked' : '' ?>>
                        Apenas substituídos
                    </label>
                </div>
                <button class="btn btn--secondary btn--sm" type="submit">Filtrar</button>
                <a class="btn btn--ghost btn--sm" href="/contadores.php">Limpar</a>
            </form>

            <div class="table-wrap">
                <table class="table" id="tabela-contadores">
                    <thead>
                        <tr>
                            <th>Série</th>
                            <th>Unidade</th>
                            <th>Instalação</th>
                            <th>Remoção</th>
                            <th class="num">Inicial</th>
                            <th class="num">Última</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($contadores === []): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <strong>Sem contadores</strong>
                                        <p>Nenhum contador corresponde ao filtro aplicado.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($contadores as $c): ?>
                                <tr>
                                    <td>
                                        <strong><?= e((string) $c['numero_serie']) ?></strong>
                                        <?php if ($c['serie_anterior'] !== null): ?>
                                            <span class="table__sub">substitui <?= e((string) $c['serie_anterior']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= e((string) $c['unidade_codigo']) ?></strong>
                                        <span class="table__sub"><?= e((string) $c['unidade_designacao']) ?></span>
                                    </td>
                                    <td><?= fmt_data((string) $c['data_instalacao']) ?></td>
                                    <td><?= fmt_data($c['data_remocao'] !== null ? (string) $c['data_remocao'] : null) ?></td>
                                    <td class="num"><?= fmt_kwh($c['leitura_inicial']) ?></td>
                                    <td class="num">
                                        <?php if ($c['ultima_leitura'] !== null): ?>
                                            <strong><?= fmt_kwh($c['ultima_leitura']) ?></strong>
                                            <span class="table__sub"><?= fmt_data((string) $c['ultima_data']) ?></span>
                                        <?php else: ?>
                                            <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= badge((string) $c['estado']) ?>
                                        <span class="table__sub"><?= (int) $c['total_leituras'] ?> leitura(s)</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head">
                <div>
                    <h3>Novo contador</h3>
                    <p>Para unidades ainda sem contador activo.</p>
                </div>
            </div>
            <div class="card__body">
                <?php if ($unidadesSemContador === []): ?>
                    <div class="empty-state">
                        <strong>Todas as unidades têm contador</strong>
                        <p>Utilize a substituição para trocar um dispositivo existente.</p>
                    </div>
                <?php else: ?>
                    <form method="post" action="/actions/contador_criar.php" data-once>
                        <?= csrf_field() ?>
                        <div class="stack stack--sm">
                            <div class="field">
                                <label for="unidade_id">Unidade *</label>
                                <select id="unidade_id" name="unidade_id" required>
                                    <?php foreach ($unidadesSemContador as $u): ?>
                                        <option value="<?= (int) $u['id'] ?>">
                                            <?= e((string) $u['codigo']) ?> · <?= e((string) $u['designacao']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label for="numero_serie">Número de série *</label>
                                <input id="numero_serie" name="numero_serie" type="text" maxlength="60" required
                                       placeholder="M-005">
                            </div>

                            <div class="field">
                                <label for="leitura_inicial">Leitura inicial (kWh) *</label>
                                <input id="leitura_inicial" name="leitura_inicial" type="number" step="0.01" min="0"
                                       value="0" required>
                            </div>

                            <div class="field">
                                <label for="data_instalacao">Data de instalação *</label>
                                <input id="data_instalacao" name="data_instalacao" type="date" required data-default-today>
                            </div>
                        </div>

                        <div class="form-actions mt-16">
                            <button class="btn btn--primary" type="submit">Criar contador</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Cadeia de medição</h3></div>
            <div class="card__body">
                <p class="small muted">O consumo de um período soma os troços de todos os contadores que estiveram activos:</p>
                <ul class="list list--divided mt-16">
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--success">A</span>
                        <div class="list-item__body">
                            <strong>Contador antigo</strong>
                            <p>Contribui com a leitura final menos a última leitura antes do período.</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--success">B</span>
                        <div class="list-item__body">
                            <strong>Contador novo</strong>
                            <p>Contribui com a leitura final menos a leitura inicial registada na substituição.</p>
                        </div>
                    </li>
                    <li class="list-item">
                        <span class="list-item__icon list-item__icon--danger">!</span>
                        <div class="list-item__body">
                            <strong>Troço negativo</strong>
                            <p>Nunca é aceite como crédito. É bloqueado e sinalizado como anomalia (RN-02).</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
