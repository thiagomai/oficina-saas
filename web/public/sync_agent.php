<?php
date_default_timezone_set('America/Sao_Paulo');

// sync_agent.php
// Script rodando no servidor local (Windows) do cliente
// Envia dados do Firebird (Altacomerce) para a API do SaaS

$configFile = __DIR__ . '/local_config.json';
$config = [];
if (file_exists($configFile)) {
    $config = json_decode(file_get_contents($configFile), true) ?: [];
}

define('API_URL', $config['api_url'] ?? 'http://clinjeep.tmatecnologia.com/api/sync');







define('API_KEY', $config['api_key'] ?? 'test_api_key_clinjeep_8892');







define('TENANT_ID', $config['tenant_id'] ?? 1);







// Caminho do banco local







$dbPath = $config['db_path'] ?? 'C:\\AltaComerce\\DADOS.FDB';







define('DB_DSN', "firebird:dbname=localhost/3051:$dbPath;charset=UTF8");







define('DB_USER', $config['db_user'] ?? 'SYSDBA');







define('DB_PASS', $config['db_pass'] ?? 'masterkey');







define('BATCH_SIZE', 100);







define('LOG_FILE', __DIR__ . '/sync.log');







define('STATE_FILE',__DIR__ . '/sync_state.json');







define('LOCK_FILE',  __DIR__ . '/sync_agent.lock');







define('PAUSE_FILE', __DIR__ . '/pause_state.json');







// ── Prevenir mÃºltiplas execuÃ§Ãµes ───────────────────────────────────────────







$lockFp = fopen(LOCK_FILE, 'c');







if (!flock($lockFp, LOCK_EX | LOCK_NB)) {







    exit(0); // outra instÃ¢ncia jÃ¡ rodando







}







register_shutdown_function(function() use ($lockFp) {







    flock($lockFp, LOCK_UN);







    fclose($lockFp);







});







// ── Verificar pausa ───────────────────────────────────────────────────────







if (file_exists(PAUSE_FILE)) {







    $pause = json_decode(file_get_contents(PAUSE_FILE), true);







    if (!empty($pause['paused'])) {







        $until = $pause['until'] ?? null; // null = indefinido







        if ($until === null || strtotime($until) > time()) {







            $msg = $until







                ? 'pausado até ' . date('d/m/Y H:i', strtotime($until))







                : 'pausado indefinidamente';







            $line = '[' . date('Y-m-d H:i:s') . "] ⏸ Sync $msg — ignorando execução." . PHP_EOL;







            file_put_contents(LOG_FILE, $line, FILE_APPEND);







            exit(0);







        }







        // Pausa expirou — remove o arquivo







        unlink(PAUSE_FILE);







    }







}







// ── Helpers ───────────────────────────────────────────────────────────────







function getLocalIPs(): array {







    $ips = [];







    







    // Tentativa usando ipconfig no Windows







    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {







        @exec('ipconfig', $output);







        if (is_array($output)) {







            foreach ($output as $line) {







                if (preg_match('/IPv4.*:\s*([0-9\.]+)/i', $line, $match)) {







                    $ip = trim($match[1]);







                    if ($ip && $ip !== '127.0.0.1') {







                        $ips[] = $ip;







                    }







                }







            }







        }







    }







    







    // Fallback padrão se falhar ou não for Windows







    if (empty($ips)) {







        $hostname = gethostname();







        $ipsByHost = @gethostbynamel($hostname);







        if (is_array($ipsByHost)) {







            foreach ($ipsByHost as $ip) {







                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {







                    $ips[] = $ip;







                }







            }







        }







    }







    







    return array_unique($ips);







}







function getSyncHeaders(): array {







    $ips = implode(',', getLocalIPs());







    $host = gethostname();







    return [







        'X-Api-Key: ' . API_KEY,







        'X-Local-IPs: ' . $ips,







        'X-Local-Host: ' . $host,







        'X-Local-Port: 8002'







    ];







}







function sanitizeForFirebird(string $str): string {







    if (empty($str)) return '';







    $clean = preg_replace('/[^\x00-\xFF]/u', ' ', $str);







    if ($clean === null) {







        return $str;







    }







    return $clean;







}







function writeLog(string $msg): void {







    $line = '[' . date('Y-m-d H:i:s') . "] $msg" . PHP_EOL;







    echo $line;







    file_put_contents(LOG_FILE, $line, FILE_APPEND);







}







function utf8ize($mixed) {







    if (is_array($mixed)) {







        foreach ($mixed as $k => $v) $mixed[$k] = utf8ize($v);







    } elseif (is_string($mixed)) {







        if (mb_check_encoding($mixed, 'UTF-8')) {
            for ($i = 0; $i < 4; $i++) {
                $iso = @mb_convert_encoding($mixed, 'ISO-8859-1', 'UTF-8');
                if ($iso !== false && $iso !== $mixed && mb_check_encoding($iso, 'UTF-8')) {
                    $mixed = $iso;
                } else {
                    break;
                }
            }
        } else {
            $mixed = mb_convert_encoding($mixed, 'UTF-8', 'Windows-1252');
        }







    }







    return $mixed;







}







// ── Estado: último COD_VEN e DATA sincronizados ───────────────────────────







$lastCodVen = 0;







$lastSync = '1970-01-01 00:00:00';







if (file_exists(STATE_FILE)) {







    $s = json_decode(file_get_contents(STATE_FILE), true);







    $lastCodVen = (int)($s['last_cod_ven'] ?? 0);







    $lastSync = $s['last_sync'] ?? '1970-01-01 00:00:00';







}







// Marca o horário de início (para salvar no state no fim)







$syncStartTime = date('Y-m-d H:i:s');







writeLog("Iniciando. Último COD_VEN: $lastCodVen | Última Sincronização: $lastSync");







// ── Conexão Firebird ──────────────────────────────────────────────────────







try {







    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [







        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,







        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,







    ]);







} catch (PDOException $e) {







    writeLog("Erro Firebird: " . $e->getMessage());







    exit(1);







}







// ── Sincronizar Vendedores/Consultores primeiro ─────────────────────────────







syncSalespersons($pdo);







// ── Sincronizar Técnicos/Mecânicos ──────────────────────────────────────────







syncTechnicians($pdo);







// ── Sincronizar OSs criadas na Web para o Banco Local ────────────────────────







syncWebCreatedOrders($pdo);







function syncSalespersons($pdo) {







    writeLog("Sincronizando vendedores...");







    try {







        $stmt = $pdo->query("SELECT COD_VEND, NOME_VEND, ATIVO_VEND FROM VENDEDOR");







        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);







        







        $vendedores = [];







        foreach ($rows as $r) {







            $name = trim($r['NOME_VEND'] ?? '');







            // Desvincular terceirizados/técnicos da lista de vendedores







            if (strpos(strtoupper($name), 'TERCEIRIZADO') !== false) {







                continue;







            }







            $vendedores[] = [







                'cod_vend'   => (int)$r['COD_VEND'],







                'nome_vend'  => $name,







                'ativo_vend' => trim($r['ATIVO_VEND'] ?? '') ?: 'S'







            ];







        }







        







        if (empty($vendedores)) {







            writeLog("  ✓ Nenhum vendedor encontrado no banco local.");







            return;







        }







        







        $vendedoresUrl = dirname(API_URL) . '/sync/vendedores';







        $ch = curl_init($vendedoresUrl);







        curl_setopt_array($ch, [







            CURLOPT_RETURNTRANSFER => true,







            CURLOPT_POST           => true,







            CURLOPT_POSTFIELDS     => json_encode(utf8ize($vendedores)),







            CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], getSyncHeaders()),







            CURLOPT_TIMEOUT        => 30,







        ]);







        $response = curl_exec($ch);







        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);







        curl_close($ch);







        







        if ($httpCode === 200) {







            writeLog("  ✓ Sincronizados " . count($vendedores) . " vendedores.");







        } else {







            writeLog("  ✗ Erro ao sincronizar vendedores: HTTP $httpCode - $response");







        }







    } catch (Exception $e) {







        writeLog("  ✗ Erro ao sincronizar vendedores: " . $e->getMessage());







    }







}







function syncTechnicians($pdo) {







    writeLog("Sincronizando técnicos/funcionários (tabela FUNCIONARIO)...");







    try {







        $stmt = $pdo->query("SELECT COD_FUN, NOME_FUN FROM FUNCIONARIO WHERE TIPO_FUNCIONARIO = 0 AND ATIVO = 0");







        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);







        







        $tecnicos = [];







        foreach ($rows as $r) {







            if (empty($r['COD_FUN'])) continue;







            $tecnicos[] = [







                'cod_tec'   => (int)$r['COD_FUN'],







                'nome_tec'  => trim($r['NOME_FUN'] ?? ''),







                'ativo_tec' => 'S'







            ];







        }







        







        if (empty($tecnicos)) {







            writeLog("  ✓ Nenhum funcionário ativo do tipo técnico encontrado no banco local.");







            return;







        }







        







        $tecnicosUrl = dirname(API_URL) . '/sync/tecnicos';







        $ch = curl_init($tecnicosUrl);







        curl_setopt_array($ch, [







            CURLOPT_RETURNTRANSFER => true,







            CURLOPT_POST           => true,







            CURLOPT_POSTFIELDS     => json_encode(utf8ize($tecnicos)),







            CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], getSyncHeaders()),







            CURLOPT_TIMEOUT        => 30,







        ]);







        $response = curl_exec($ch);







        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);







        curl_close($ch);







        







        if ($httpCode === 200) {







            writeLog("  ✓ Sincronizados " . count($tecnicos) . " técnicos.");







        } else {







            writeLog("  ✗ Erro ao sincronizar técnicos: HTTP $httpCode - $response");







        }







    } catch (Exception $e) {







        writeLog("  ✗ Erro ao sincronizar técnicos: " . $e->getMessage());







    }







}







function syncWebCreatedOrders($pdo) {







    writeLog("Verificando se há OSs criadas na nuvem aguardando sincronização local...");







    $pendingUrl = dirname(API_URL) . '/sync/pending-web';







    $ch = curl_init($pendingUrl);







    curl_setopt_array($ch, [







        CURLOPT_RETURNTRANSFER => true,







        CURLOPT_HTTPHEADER     => getSyncHeaders(),







        CURLOPT_TIMEOUT        => 30,







    ]);







    $response = curl_exec($ch);







    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);







    curl_close($ch);







    if ($httpCode !== 200) {







        writeLog("  ✗ Erro ao buscar OSs pendentes da Web. HTTP $httpCode");







        return;







    }







    $orders = json_decode($response, true);







    if (!is_array($orders)) {







        writeLog("  ✗ Resposta de OSs pendentes inválida");







        return;







    }







    if (empty($orders)) {







        writeLog("  ✓ Nenhuma OS pendente da Web encontrada.");







        return;







    }







    writeLog("  Encontradas " . count($orders) . " OSs pendentes. Iniciando inserção...");







    foreach ($orders as $os) {







        try {







            $pdo->beginTransaction();







            $clienteNome = sanitizeForFirebird(mb_strtoupper(trim($os['cliente_nome']), 'UTF-8'));







            $placa = strtoupper(trim(str_replace('-', '', $os['placa'])));







            $veiculo = sanitizeForFirebird(trim($os['veiculo']));







            $modelo = sanitizeForFirebird(trim($os['modelo'] ?? ''));







            $defeito = sanitizeForFirebird(trim($os['defeito'] ?? ''));







            $km = !empty($os['km']) ? intval($os['km']) : 0;







            $clienteTelefone = substr(preg_replace('/\D/', '', $os['cliente_telefone'] ?? ''), 0, 13);
            $birthDate = !empty($os['birth_date']) ? $os['birth_date'] : null;
            $dataEntrega = !empty($os['data_entrega']) ? $os['data_entrega'] : null;
            $motor = sanitizeForFirebird(trim($os['motor'] ?? ''));
            $chassi = sanitizeForFirebird(trim($os['chassi'] ?? ''));
            $cpfCnpj = substr(preg_replace('/\D/', '', $os['cliente_cpf_cnpj'] ?? ''), 0, 18);
            $cep = substr(preg_replace('/\D/', '', $os['cliente_cep'] ?? ''), 0, 9);
            $endereco = substr(sanitizeForFirebird(trim($os['cliente_endereco'] ?? '')), 0, 50);
            $numero = substr(sanitizeForFirebird(trim($os['cliente_numero'] ?? '')), 0, 10);
            $bairro = substr(sanitizeForFirebird(trim($os['cliente_bairro'] ?? '')), 0, 30);
            $cidade = substr(sanitizeForFirebird(trim($os['cliente_cidade'] ?? '')), 0, 30);
            $estado = substr(strtoupper(sanitizeForFirebird(trim($os['cliente_estado'] ?? ''))), 0, 2);

            // 1. Verificar/Cadastrar Cliente
            $stmtC = $pdo->prepare("SELECT COD_CLI, ENDRES_CLI, BAIRES_CLI, CIDRES_CLI, ESTRES_CLI, CEPRES_CLI, NUMRES_CLI, CNPJ_CLI, FJ_CLI, COD_CIDADE_CLI, COD_BAIRRO_CLI, CODIGO_IBGE FROM CLIENTE WHERE TRIM(NOME_CLI) = ?");
            $stmtC->execute([$clienteNome]);
            $localCli = $stmtC->fetch(PDO::FETCH_ASSOC);
            $localCodCli = $localCli ? $localCli['COD_CLI'] : null;







            if (!$localCodCli) {







                // Obter próximo código sequencial de cliente







                $localCodCli = (int)$pdo->query("SELECT COALESCE(MAX(COD_CLI), 0) + 1 FROM CLIENTE")->fetchColumn();







                if ($localCodCli < 1) $localCodCli = 1;







                $endres = !empty($endereco) ? $endereco : 'PADRAO';
                $baires = !empty($bairro) ? $bairro : 'PRESIDENTE MEDICE';
                $cidres = !empty($cidade) ? $cidade : 'BENEVIDES';
                $estres = !empty($estado) ? $estado : 'PA';
                $cepres = !empty($cep) ? $cep : '68795000';
                $numres = !empty($numero) ? $numero : '399';
                $fjCli = (strlen($cpfCnpj) === 14) ? 'J' : 'F';

                $endres = !empty($endereco) ? $endereco : 'PADRAO';
                $baires = !empty($bairro) ? $bairro : 'PRESIDENTE MEDICE';
                $cidres = !empty($cidade) ? $cidade : 'BENEVIDES';
                $estres = !empty($estado) ? $estado : 'PA';
                $cepres = !empty($cep) ? $cep : '68795000';
                $numres = !empty($numero) ? $numero : '399';
                $fjCli = (strlen($cpfCnpj) === 14) ? 'J' : 'F';

                // 1.1 Cidade (Município) lookup
                $localCodCidade = 4560; // default (Benevides)
                $localCodigoIbge = null;
                if (!empty($cidade)) {
                    $cityStmt = $pdo->prepare("SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ? AND TRIM(UF) = ?");
                    $cityStmt->execute([strtoupper($cidres), strtoupper($estres)]);
                    $cityRow = $cityStmt->fetch();
                    if ($cityRow) {
                        $localCodCidade = $cityRow['COD_CID'];
                        $localCodigoIbge = $cityRow['CODIGO_MUNICIPIO'];
                    } else {
                        $cityStmt2 = $pdo->prepare("SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ?");
                        $cityStmt2->execute([strtoupper($cidres)]);
                        $cityRow2 = $cityStmt2->fetch();
                        if ($cityRow2) {
                            $localCodCidade = $cityRow2['COD_CID'];
                            $localCodigoIbge = $cityRow2['CODIGO_MUNICIPIO'];
                        }
                    }
                }

                // 1.2 Bairro lookup or creation
                $localCodBairro = 29249; // default (Presidente Medice)
                if (!empty($bairro)) {
                    $cleanBairro = strtoupper(trim($baires));
                    $bairroStmt = $pdo->prepare("SELECT COD_BAI FROM BAIRRO WHERE TRIM(DESC_BAI) = ?");
                    $bairroStmt->execute([$cleanBairro]);
                    $bairroRow = $bairroStmt->fetch();
                    if ($bairroRow) {
                        $localCodBairro = $bairroRow['COD_BAI'];
                    } else {
                        $maxBRow = $pdo->query("SELECT COALESCE(MAX(COD_BAI), 0) + 1 FROM BAIRRO")->fetchColumn();
                        $localCodBairro = (int)$maxBRow;
                        if ($localCodBairro < 1) $localCodBairro = 1;
                        $pdo->prepare("INSERT INTO BAIRRO (COD_BAI, DESC_BAI) VALUES (?, ?)")->execute([$localCodBairro, $cleanBairro]);
                        writeLog("    + Bairro novo cadastrado locally: '$cleanBairro' com COD_BAI $localCodBairro");
                    }
                }

                $insCli = $pdo->prepare("
                    INSERT INTO CLIENTE (
                        COD_CLI, FJ_CLI, NOME_CLI, NOME_FANTASIA, COD_CLA, ATIVO_CLI, CELULAR_CLI, TELRES_CLI, NASCIMENTO_CLI, DATACADASTRO_CLI,
                        ENDRES_CLI, BAIRES_CLI, CIDRES_CLI, ESTRES_CLI, CEPRES_CLI, NUMRES_CLI, COD_PAIS, PAIS,
                        COD_CIDADE_CLI, COD_BAIRRO_CLI, ROTA_CLI, CONTROLAR_LIMITE, BLOQUEADO_CLI, TIPO_CONTRIBUINTE_ICMS,
                        ORIGEMCADASTRO, MAPEOUCLI, COD_EMP, CLIENTE_CONSORCIO, BLOQ_VENDAS_PRAZO, TIPO_REGIME_CLI,
                        TEM_IMAGEM, SEXO_CLI, EMITIR_NFCE, DIAS_NEGATIVACAO_BOL, DATA_INC_ALT, CNPJ_CLI, CODIGO_IBGE
                    ) VALUES (
                        ?, ?, ?, ?, 1, 'S', ?, ?, ?, CURRENT_DATE,
                        ?, ?, ?, ?, ?, ?, 1058, 'BRASIL',
                        ?, ?, 1, 'S', 'N', 2,
                        'AC', 'N', 1, 'N', 0, -1,
                        'N', -1, 0, 0, CURRENT_DATE, ?, ?
                    )
                ");
                $insCli->execute([
                    $localCodCli, $fjCli, $clienteNome, $clienteNome, $clienteTelefone, $clienteTelefone, $birthDate,
                    $endres, $baires, $cidres, $estres, $cepres, $numres, $localCodCidade, $localCodBairro, $cpfCnpj, $localCodigoIbge
                ]);







                $insCond = $pdo->prepare("INSERT INTO COND_PAGTO_CLI (CODCOND, COD_CLI, DATA_INC_ALT) VALUES (1, ?, CURRENT_DATE)");







                $insCond->execute([$localCodCli]);







                writeLog("    + Cliente cadastrado locally: '$clienteNome' com COD_CLI $localCodCli (e associado a CODCOND = 1)");







            } else {







                writeLog("    = Cliente existente: '$clienteNome' (COD_CLI $localCodCli)");







                // Atualizar telefone e data de nascimento do cliente







                $endres = !empty($endereco) ? $endereco : (!empty($localCli['ENDRES_CLI']) ? trim($localCli['ENDRES_CLI']) : 'PADRAO');
                $baires = !empty($bairro) ? $bairro : (!empty($localCli['BAIRES_CLI']) ? trim($localCli['BAIRES_CLI']) : 'PRESIDENTE MEDICE');
                $cidres = !empty($cidade) ? $cidade : (!empty($localCli['CIDRES_CLI']) ? trim($localCli['CIDRES_CLI']) : 'BENEVIDES');
                $estres = !empty($estado) ? $estado : (!empty($localCli['ESTRES_CLI']) ? trim($localCli['ESTRES_CLI']) : 'PA');
                $cepres = !empty($cep) ? $cep : (!empty($localCli['CEPRES_CLI']) ? trim($localCli['CEPRES_CLI']) : '68795000');
                $numres = !empty($numero) ? $numero : (!empty($localCli['NUMRES_CLI']) ? trim($localCli['NUMRES_CLI']) : '399');
                $finalCpfCnpj = !empty($cpfCnpj) ? $cpfCnpj : (!empty($localCli['CNPJ_CLI']) ? trim($localCli['CNPJ_CLI']) : '');
                $fjCli = !empty($finalCpfCnpj) ? ((strlen($finalCpfCnpj) === 14) ? 'J' : 'F') : (!empty($localCli['FJ_CLI']) ? trim($localCli['FJ_CLI']) : 'F');

                // 1.1 Cidade (Município) lookup
                $localCodCidade = !empty($localCli['COD_CIDADE_CLI']) ? $localCli['COD_CIDADE_CLI'] : 4560; // default (Benevides)
                $localCodigoIbge = !empty($localCli['CODIGO_IBGE']) ? $localCli['CODIGO_IBGE'] : null;
                if (!empty($cidade)) {
                    $cityStmt = $pdo->prepare("SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ? AND TRIM(UF) = ?");
                    $cityStmt->execute([strtoupper($cidres), strtoupper($estres)]);
                    $cityRow = $cityStmt->fetch();
                    if ($cityRow) {
                        $localCodCidade = $cityRow['COD_CID'];
                        $localCodigoIbge = $cityRow['CODIGO_MUNICIPIO'];
                    } else {
                        $cityStmt2 = $pdo->prepare("SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ?");
                        $cityStmt2->execute([strtoupper($cidres)]);
                        $cityRow2 = $cityStmt2->fetch();
                        if ($cityRow2) {
                            $localCodCidade = $cityRow2['COD_CID'];
                            $localCodigoIbge = $cityRow2['CODIGO_MUNICIPIO'];
                        }
                    }
                }

                // 1.2 Bairro lookup or creation
                $localCodBairro = !empty($localCli['COD_BAIRRO_CLI']) ? $localCli['COD_BAIRRO_CLI'] : 29249; // default (Presidente Medice)
                if (!empty($bairro)) {
                    $cleanBairro = strtoupper(trim($baires));
                    $bairroStmt = $pdo->prepare("SELECT COD_BAI FROM BAIRRO WHERE TRIM(DESC_BAI) = ?");
                    $bairroStmt->execute([$cleanBairro]);
                    $bairroRow = $bairroStmt->fetch();
                    if ($bairroRow) {
                        $localCodBairro = $bairroRow['COD_BAI'];
                    } else {
                        $maxBRow = $pdo->query("SELECT COALESCE(MAX(COD_BAI), 0) + 1 FROM BAIRRO")->fetchColumn();
                        $localCodBairro = (int)$maxBRow;
                        if ($localCodBairro < 1) $localCodBairro = 1;
                        $pdo->prepare("INSERT INTO BAIRRO (COD_BAI, DESC_BAI) VALUES (?, ?)")->execute([$localCodBairro, $cleanBairro]);
                        writeLog("    + Bairro novo cadastrado locally: '$cleanBairro' com COD_BAI $localCodBairro");
                    }
                }

                // Atualizar telefone, data de nascimento, endereço, documento, bairro, cidade e código IBGE do cliente
                $upCli = $pdo->prepare("UPDATE CLIENTE SET CELULAR_CLI = ?, TELRES_CLI = ?, NASCIMENTO_CLI = ?, CNPJ_CLI = ?, ENDRES_CLI = ?, BAIRES_CLI = ?, CIDRES_CLI = ?, ESTRES_CLI = ?, CEPRES_CLI = ?, NUMRES_CLI = ?, FJ_CLI = ?, COD_CIDADE_CLI = ?, COD_BAIRRO_CLI = ?, CODIGO_IBGE = ? WHERE COD_CLI = ?");
                $upCli->execute([$clienteTelefone, $clienteTelefone, $birthDate, $finalCpfCnpj, $endres, $baires, $cidres, $estres, $cepres, $numres, $fjCli, $localCodCidade, $localCodBairro, $localCodigoIbge, $localCodCli]);







            }







            // 2. Verificar/Cadastrar Veículo







            $stmtV = $pdo->prepare("SELECT COD FROM CLIENTE_VEICULOS WHERE TRIM(PLACA) = ?");







            $stmtV->execute([$placa]);







            $localVehCod = $stmtV->fetchColumn();







            if (!$localVehCod) {







                // Inserir veículo. COD é nulo para disparar o trigger CLIENTE_VEICULOS_BI







                $insVeh = $pdo->prepare("







                    INSERT INTO CLIENTE_VEICULOS (COD_CLI, PLACA, MARCA, MODELO) 







                    VALUES (?, ?, ?, ?)







                ");







                $insVeh->execute([$localCodCli, $placa, $veiculo, $modelo]);







                writeLog("    + Veículo cadastrado locally: Placa $placa ($veiculo $modelo)");







            } else {







                // Atualizar informações do veículo







                $upVeh = $pdo->prepare("







                    UPDATE CLIENTE_VEICULOS 







                    SET MARCA = ?, MODELO = ?, COD_CLI = ? 







                    WHERE PLACA = ?







                ");







                $upVeh->execute([$veiculo, $modelo, $localCodCli, $placa]);







                writeLog("    = Veículo existente atualizado: Placa $placa");







            }







            // 2b. Verificar/Cadastrar Veículo na tabela PLACAS (Local)







            $stmtP = $pdo->prepare("SELECT PLACA FROM PLACAS WHERE TRIM(PLACA) = ?");







            $stmtP->execute([$placa]);







            $localPlacaExists = $stmtP->fetchColumn();







            if (!$localPlacaExists) {







                $insPlaca = $pdo->prepare("







                    INSERT INTO PLACAS (PLACA, COD_CLI, MODELO, NOME_VEIC, CHASSI, MOTOR_VEIC, DATA_CADASTRO) 







                    VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE)







                ");







                $insPlaca->execute([$placa, $localCodCli, $modelo, $veiculo, $chassi, $motor]);







                writeLog("    + Veículo cadastrado locally na tabela PLACAS: Placa $placa (Chassi: $chassi, Motor: $motor)");







            } else {







                $upPlaca = $pdo->prepare("







                    UPDATE PLACAS 







                    SET COD_CLI = ?, MODELO = ?, NOME_VEIC = ?, CHASSI = ?, MOTOR_VEIC = ? 







                    WHERE TRIM(PLACA) = ?







                ");







                $upPlaca->execute([$localCodCli, $modelo, $veiculo, $chassi, $motor, $placa]);







                writeLog("    = Veículo existente na tabela PLACAS atualizado: Placa $placa (Chassi: $chassi, Motor: $motor)");







            }







            // 3. Cadastrar Venda (Ordem de Serviço)







            $localCodVen = (int)$pdo->query("SELECT GEN_ID(GNT_COD_VENDA, 1) FROM RDB\$DATABASE")->fetchColumn();







            $defeitoCompleto = $defeito;







            if (!empty($motor) || !empty($chassi)) {







                $prefix = '';







                if (!empty($motor)) $prefix .= "[Motor: $motor] ";







                if (!empty($chassi)) $prefix .= "[Chassi: $chassi] ";







                $defeitoCompleto = rtrim($prefix) . "\n" . $defeito;







            }







            // Build visual widgets and inspection checklist summary







            $inspSummary = "";







            $boxName = trim($os['box_name'] ?? '');







            $prismaName = trim($os['prisma_name'] ?? '');







            







            if (!empty($boxName)) {







                $inspSummary .= "\n📍 BOX: $boxName";







            }







            if (!empty($prismaName)) {







                $inspSummary .= "\n📍 PRISMA: $prismaName";







            }







            if (!empty($os['inspecao']) && is_array($os['inspecao'])) {







                $painelLights = [];







                $fuelLevel = "";







                $glassStatus = [];







                $tireStatus = [];







                $checklistFails = [];







                







                foreach ($os['inspecao'] as $item) {







                    $cat = $item['categoria'] ?? '';







                    $name = $item['item'] ?? '';







                    $status = $item['status'] ?? 'ok';







                    $obsText = trim($item['obs'] ?? '');







                    







                    if ($cat === 'Painel') {







                        if ($status === 'reprovado') {







                            $painelLights[] = $name;







                        }







                    } elseif ($cat === 'Combustível') {







                        if ($name === 'Nível') {







                            $fuelLevel = ucfirst($status);







                        }







                    } elseif ($cat === 'Vidros') {







                        $glassStatus[] = "$name: " . ($status === 'ok' ? 'Bom' : ($status === 'atencao' ? 'Riscado' : 'Trincado'));







                    } elseif ($cat === 'Pneus') {







                        $tireStatus[] = "$name: " . ($status === 'ok' ? 'Bom' : ($status === 'atencao' ? 'Regular' : 'Ruim'));







                    } else {







                        if ($status !== 'ok') {







                            $lbl = ($status === 'atencao' ? '⚠ Atenção' : '✕ Reprovado');







                            $itemSummary = "- $name: $lbl";







                            if (!empty($obsText)) {







                                $itemSummary .= " ($obsText)";







                            }







                            $checklistFails[] = $itemSummary;







                        }







                    }







                }







                







                $inspSummary .= "\n\n📋 RELATÓRIO DE INSPEÇÃO VISUAL:";







                







                if (!empty($painelLights)) {







                    $inspSummary .= "\n⚠️ LÂMPADAS DE ALERTA ATIVAS: " . implode(', ', $painelLights);







                } else {







                    $inspSummary .= "\n⚠️ LÂMPADAS DE ALERTA: Nenhuma luz ativa";







                }







                







                if (!empty($fuelLevel)) {







                    $inspSummary .= "\n⛽ NÍVEL DE COMBUSTÍVEL: $fuelLevel";







                }







                







                if (!empty($glassStatus)) {







                    $inspSummary .= "\n💎 ESTADO DOS VIDROS:\n  " . implode("\n  ", $glassStatus);







                }







                







                if (!empty($tireStatus)) {







                    $inspSummary .= "\n🚗 ESTADO GERAL DOS PNEUS:\n  " . implode("\n  ", $tireStatus);







                }







                







                if (!empty($checklistFails)) {







                    $inspSummary .= "\n🔍 ANOMALIAS DETECTADAS NO CHECKLIST:\n  " . implode("\n  ", $checklistFails);







                } else {







                    $inspSummary .= "\n🔍 CHECKLIST: Nenhum problema detectado nos itens adicionais";







                }







            }







            // Do not append inspection summary to defeitoCompleto to keep it web-only







            // if (!empty($inspSummary)) {







            //     $defeitoCompleto .= "\n" . trim($inspSummary);







            // }







            $localCodVend = 1;







            if (!empty($os['cod_vend'])) {







                $stmtVend = $pdo->prepare("SELECT COD_VEND FROM VENDEDOR WHERE COD_VEND = ?");







                $stmtVend->execute([intval($os['cod_vend'])]);







                $existsVend = $stmtVend->fetchColumn();







                if ($existsVend) {







                    $localCodVend = intval($os['cod_vend']);







                }







            }







            $insVenda = $pdo->prepare("







                INSERT INTO VENDAS (







                    COD_VEN, TIPO_PEDIDO, DATA_VEN, DATA_HORA_VEN, DATA_ENTREGA, COD_CLI, R04_NOME_CLIENTE,







                    POSTO_PLACA, OS_IDENTIFICADOR, POSTO_KILOMETRAGEM, OS_EQUIPAMENTO, OS_MODELO, OS_DEFEITO,







                    COD_EMP, COD_CAI, COD_TPV, COD_USU, COD_VEND, ST_PEDIDO, STATUS_OS, DTMUDANCA







                ) VALUES (







                    ?, 2, CURRENT_DATE, CURRENT_TIMESTAMP, ?, ?, ?,







                    ?, ?, ?, ?, ?, ?,







                    1, 1, 1, 1, ?, 'A', 0, CURRENT_TIMESTAMP







                )







            ");







            $insVenda->execute([







                $localCodVen, $dataEntrega, $localCodCli, $clienteNome,







                $placa, $placa, $km, $veiculo, $modelo, $defeitoCompleto,







                $localCodVend







            ]);







            writeLog("[DOWNLOAD_WEB] OS importada da Web: Placa $placa | Cliente $clienteNome | COD_VEN local: $localCodVen");







            $pdo->commit();







            // 4. Confirmar na nuvem







            $confirmUrl = dirname(API_URL) . '/sync/confirm-web';







            $confirmPayload = [







                'id'      => (int)$os['id'],







                'cod_ven' => $localCodVen,







                'cod_cli' => $localCodCli







            ];







            







            $ch = curl_init($confirmUrl);







            curl_setopt_array($ch, [







                CURLOPT_RETURNTRANSFER => true,







                CURLOPT_POST           => true,







                CURLOPT_POSTFIELDS     => json_encode($confirmPayload),







                CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], getSyncHeaders()),







                CURLOPT_TIMEOUT        => 30,







            ]);







            $confirmRes = curl_exec($ch);







            $confirmCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);







            curl_close($ch);







            if ($confirmCode === 200) {







                $confirmData = json_decode($confirmRes, true);







                if (($confirmData['status'] ?? '') === 'success') {







                    writeLog("    ✓ Confirmação enviada e confirmada na nuvem para a OS provisória " . $os['cod_ven']);







                } else {







                    writeLog("    ✗ Falha na confirmação da nuvem: " . ($confirmData['message'] ?? $confirmRes));







                }







            } else {







                writeLog("    ✗ Falha ao enviar confirmação para a nuvem (HTTP $confirmCode): $confirmRes");







            }







        } catch (Exception $e) {







            if ($pdo->inTransaction()) {







                $pdo->rollBack();







            }







            writeLog("    ✗ Erro ao processar OS da nuvem " . $os['cod_ven'] . ": " . $e->getMessage());







        }







    }







}







// ── Buscar todos os IDs que precisam ser sincronizados ────────────────────







// Pega novas vendas (> last_cod_ven) E vendas antigas que foram modificadas recentemente







$stmtIds = $pdo->prepare("

    SELECT COD_VEN FROM VENDAS 

    WHERE TIPO_PEDIDO IN (0, 1, 2) 

      AND DATA_VEN >= '2026-01-01'

      AND (

          COD_VEN > ?                              

          OR (COD_VEN <= ? AND DTMUDANCA >= ?)    

      )

    ORDER BY COD_VEN ASC

");







// Nota: COD_VEN > last_cod_ven pega novas vendas







// COD_VEN <= last_cod_ven AND DTMUDANCA >= last_sync pega atualizações (inclui o próprio last)







$stmtIds->execute([$lastCodVen, $lastCodVen, $lastSync]);







$allIdsToSync = $stmtIds->fetchAll(PDO::FETCH_COLUMN);







if (empty($allIdsToSync)) {







    writeLog("Concluído! Nenhum registro novo ou alterado encontrado.");







    exit(0);







}







writeLog("Total de registros para sincronizar (novos e atualizados): " . count($allIdsToSync));







$chunks = array_chunk($allIdsToSync, BATCH_SIZE);







$totalEnviados = 0;







$maxCodVen = $lastCodVen;







foreach ($chunks as $chunk) {







    $inList = implode(',', $chunk);







    







    $stmt = $pdo->query("







        SELECT 







            v.COD_VEN, v.TIPO_PEDIDO, v.DATA_VEN, v.DATA_HORA_VEN, v.DATA_FATURA, v.COD_CLI,







            TRIM(v.R04_NOME_CLIENTE) AS CLIENTE_NOME,







            v.TOT_PRODUTO, v.TOT_SERVICO, v.TOT_GERAL,







            TRIM(v.POSTO_PLACA)       AS PLACA,







            v.POSTO_KILOMETRAGEM      AS KM,







            TRIM(v.OS_EQUIPAMENTO)    AS EQUIP,







            TRIM(v.OS_MODELO)         AS MODELO,







            TRIM(v.OS_RESPONSAVEL)    AS RESP,







            v.DTMUDANCA, v.STATUS_OS,







            TRIM(v.ST_PEDIDO)         AS ST_PEDIDO,







            TRIM(v.DESC_STATUS)       AS STATUS_DESC,







            TRIM(v.OS_IDENTIFICADOR)  AS PLACA_OS,







            TRIM(v.OS_DEFEITO)        AS OS_DEFEITO,







            v.OBS_PED, v.DATA_ENTREGA, v.COD_VEND,







            c.CELULAR_CLI, c.FONE1_CLI, c.NASCIMENTO_CLI, c.EMAIL_CLI







        FROM VENDAS v







        LEFT JOIN CLIENTE c ON c.COD_CLI = v.COD_CLI







        WHERE v.COD_VEN IN ($inList)







        ORDER BY v.COD_VEN ASC







    ");







    $vendas = $stmt->fetchAll();







    writeLog("Enviando lote de " . count($vendas) . " registros...");







    $payload = [];







    foreach ($vendas as $v) {







        $codVen = (int)$v['COD_VEN'];







        $placa = !empty($v['PLACA_OS']) ? $v['PLACA_OS'] : ($v['PLACA'] ?? '');







        $obs = '';







        if (isset($v['OBS_PED'])) {







            $obs = is_resource($v['OBS_PED']) ? stream_get_contents($v['OBS_PED']) : $v['OBS_PED'];







        }







        // Itens







        $si = $pdo->prepare("SELECT COD_PRO, TRIM(DESCRICAO) AS DESCRICAO, QUANT, VALOR, VALOR_CUSTO, DESCONTO, CANCELADO FROM ITENS_VENDA WHERE COD_VEN = :c");







        $si->execute(['c' => $codVen]);







        $itens = $si->fetchAll();







        // Servicos







        $ss = $pdo->prepare("SELECT COD_SERV, TRIM(DESC_SERV) AS DESCRICAO, COD_TEC, TRIM(NOME_TEC) AS TECNICO_NOME, QTD, PRECO, DESCONTO, TOTAL_SERV AS TOTAL FROM SERVICOS_VENDA WHERE COD_VEN = :c");







        $ss->execute(['c' => $codVen]);







        $servicos = $ss->fetchAll();







        $phone = !empty($v['CELULAR_CLI']) ? trim($v['CELULAR_CLI']) : (!empty($v['FONE1_CLI']) ? trim($v['FONE1_CLI']) : '');







        $birthDate = !empty($v['NASCIMENTO_CLI']) ? substr($v['NASCIMENTO_CLI'], 0, 10) : null;







        $payload[] = [







            'cod_ven'        => $codVen,







            'tipo_pedido'    => $v['TIPO_PEDIDO'],







            'data_ven'       => $v['DATA_VEN'],







            'data_fatura'    => !empty($v['DATA_FATURA']) ? substr($v['DATA_FATURA'], 0, 10) : null,







            'data_hora_ven'  => !empty($v['DATA_HORA_VEN']) ? date('Y-m-d H:i:s', strtotime($v['DATA_HORA_VEN'] . ' -3 hours')) : null,







            'data_entrega'   => $v['DATA_ENTREGA'] ?? null,







            'cod_cli'        => $v['COD_CLI'],







            'cliente_nome'   => $v['CLIENTE_NOME'],







            'cliente_telefone'=> $phone,







            'cliente_email'  => $v['EMAIL_CLI'] ?? null,







            'birth_date'     => $birthDate,







            'cod_vend'       => $v['COD_VEND'] ?? null,







            'veiculo'        => $v['EQUIP'],







            'modelo'         => $v['MODELO'],







            'placa'          => $placa,







            'km'             => $v['KM'],







            'defeito'        => $v['OS_DEFEITO'],







            'total_produtos' => $v['TOT_PRODUTO'],







            'total_servicos' => $v['TOT_SERVICO'],







            'total_geral'    => $v['TOT_GERAL'],







            'status_os'      => $v['ST_PEDIDO'] ?? $v['STATUS_OS'],







            'status_desc'    => $v['STATUS_DESC'],







            'obs'            => $obs,







            'dtmudanca'      => !empty($v['DTMUDANCA']) ? date('Y-m-d H:i:s', strtotime($v['DTMUDANCA'] . ' -3 hours')) : null,







            'itens'          => $itens,







            'servicos'       => $servicos,







        ];







        if ($codVen > $maxCodVen) $maxCodVen = $codVen;







    }







    // Enviar lote







    $json = json_encode(utf8ize($payload), JSON_UNESCAPED_UNICODE);







    if ($json === false) {







        writeLog("Erro JSON: " . json_last_error_msg());







        exit(1);







    }







    $ch = curl_init(API_URL);







    curl_setopt_array($ch, [







        CURLOPT_RETURNTRANSFER => true,







        CURLOPT_POST           => true,







        CURLOPT_POSTFIELDS     => $json,







        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], getSyncHeaders()),







        CURLOPT_TIMEOUT        => 120,







    ]);







    $response = curl_exec($ch);







    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);







    curl_close($ch);







    if ($httpCode === 200) {







        $res = json_decode($response, true);







        if (($res['status'] ?? '') === 'success') {







            $totalEnviados += (int)($res['processed'] ?? count($payload));







            $lastCodVen = $maxCodVen;







            







            // Salva estado após cada lote de sucesso







            // last_sync = horário atual para capturar alterações posteriores ao início







            file_put_contents(STATE_FILE, json_encode([







                'last_cod_ven' => $lastCodVen,







                'last_sync'    => date('Y-m-d H:i:s'),







            ]));







            







            writeLog("  ✓ Aceitos. Total acumulado: $totalEnviados (último COD_VEN: $lastCodVen)");







        } else {







            writeLog("  ✗ API erro: $response");







            exit(1);







        }







    } else {







        writeLog("  ✗ HTTP $httpCode: $response");







        exit(1);







    }







}







writeLog("Concluído! Total enviados nesta execução: $totalEnviados registros.");

