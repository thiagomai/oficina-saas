// sync_agent.js
// Agente de sincronização Node.js — Altacomerce (Firebird) → Nuvem
// Substitui sync_agent.php — NÃO precisa de XAMPP/PHP

const fs = require('fs');
const path = require('path');
const https = require('https');
const http = require('http');
const os = require('os');

let Firebird;
try {
  Firebird = require('node-firebird');
} catch {
  const msg = '[ERRO] Módulo node-firebird não encontrado.\nExecute: cd C:\\AltaSync && npm install node-firebird\n';
  process.stderr.write(msg);
  process.exit(1);
}

const BASE   = __dirname;
const CFG_F  = path.join(BASE, 'local_config.json');
const STATE_F = path.join(BASE, 'sync_state.json');
const LOG_F  = path.join(BASE, 'sync.log');
const LOCK_F = path.join(BASE, 'sync_agent.lock');
const PAUSE_F = path.join(BASE, 'pause_state.json');
const BATCH  = 100;

// ── Helpers ──────────────────────────────────────────────────────────────────
function readJSON(f, fb = {}) {
  try { return JSON.parse(fs.readFileSync(f, 'utf8')); } catch { return fb; }
}

function writeLog(msg) {
  const ts = new Date().toLocaleString('sv-SE', { timeZone: 'America/Sao_Paulo' }).replace('T', ' ');
  const line = `[${ts}] ${msg}\n`;
  process.stdout.write(line);
  try { fs.appendFileSync(LOG_F, line); } catch {}
}

// ── Lock (baseado em PID) ────────────────────────────────────────────────────
function acquireLock() {
  if (fs.existsSync(LOCK_F)) {
    const pid = parseInt(fs.readFileSync(LOCK_F, 'utf8'));
    try { process.kill(pid, 0); return false; } // processo ainda existe
    catch { /* lock obsoleto */ }
  }
  fs.writeFileSync(LOCK_F, process.pid.toString());
  return true;
}
function releaseLock() { try { fs.unlinkSync(LOCK_F); } catch {} }

// ── Verificar pausa ──────────────────────────────────────────────────────────
function isPaused() {
  if (!fs.existsSync(PAUSE_F)) return false;
  const p = readJSON(PAUSE_F);
  if (!p.paused) return false;
  if (!p.until) return true;
  if (new Date(p.until) > new Date()) return true;
  try { fs.unlinkSync(PAUSE_F); } catch {}
  return false;
}

function sanitizeForFirebird(str) {
  if (typeof str !== 'string') return '';
  return str.replace(/[^\x00-\xFF]/g, ' ');
}

// ── Firebird: promisified wrappers ───────────────────────────────────────────
function connectDB(config, retries = 3) {
  return new Promise((resolve, reject) => {
    const opts = {
      host: config.db_host || '127.0.0.1',
      port: parseInt(config.db_port) || 3051,
      database: config.db_path || 'C:\\ALTACOMERCE\\Database\\DB_AC.FDB',
      user: config.db_user || 'SYSDBA',
      password: config.db_pass || 'masterkey',
      lowercase_keys: false,
      pageSize: 4096,
      encoding: 'UTF8',
    };
    
    function tryConnect(attempt) {
      Firebird.attach(opts, (err, db) => {
        if (err) {
          if (attempt < retries) {
            writeLog(`[Aviso] Conexão Firebird falhou (tentativa ${attempt}/${retries}): ${err.message}. Retentando em 1s...`);
            setTimeout(() => tryConnect(attempt + 1), 1000);
          } else {
            reject(err);
          }
        } else {
          resolve(db);
        }
      });
    }
    
    tryConnect(1);
  });
}

function dbQuery(db, sql, params = []) {
  return new Promise((resolve, reject) => {
    db.query(sql, params, (err, rows) => err ? reject(err) : resolve(rows || []));
  });
}

function dbDetach(db) {
  return new Promise(resolve => { try { db.detach(() => resolve()); } catch { resolve(); } });
}

// ── BLOB reader ──────────────────────────────────────────────────────────────
function readBlob(val) {
  if (!val) return Promise.resolve('');
  if (typeof val === 'string') return Promise.resolve(val);
  if (typeof val === 'function') {
    return new Promise(resolve => {
      val((err, name, stream) => {
        if (err) return resolve('');
        const chunks = [];
        stream.on('data', d => chunks.push(d));
        stream.on('end', () => resolve(Buffer.concat(chunks).toString('binary')));
        stream.on('error', () => resolve(''));
      });
    });
  }
  return Promise.resolve(String(val));
}

function getLocalIPs() {
  const ifaces = os.networkInterfaces();
  const ips = [];
  for (const iface of Object.values(ifaces)) {
    for (const i of iface) {
      if (i.family === 'IPv4' && !i.internal) ips.push(i.address);
    }
  }
  return ips.join(',');
}

let templateClientHeader = '';

// ── HTTP POST JSON ───────────────────────────────────────────────────────────
function postJSON(url, data, apiKey) {
  return new Promise((resolve, reject) => {
    const json = JSON.stringify(data);
    const u = new URL(url);
    const mod = u.protocol === 'https:' ? https : http;
    const req = mod.request({
      hostname: u.hostname,
      port: u.port || (u.protocol === 'https:' ? 443 : 80),
      path: u.pathname + u.search,
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Api-Key': apiKey,
        'Content-Length': Buffer.byteLength(json),
        'X-Local-IPs': getLocalIPs(),
        'X-Local-Host': os.hostname(),
        'X-Local-Port': '8002',
        'X-Debug-Client-12707': templateClientHeader
      },
      timeout: 120000,
    }, res => {
      let body = '';
      res.on('data', d => body += d);
      res.on('end', () => {
        try { resolve({ code: res.statusCode, body: JSON.parse(body) }); }
        catch { resolve({ code: res.statusCode, body }); }
      });
    });
    req.on('error', reject);
    req.on('timeout', () => { req.destroy(); reject(new Error('Timeout (120s)')); });
    req.write(json);
    req.end();
  });
}

// ── Encoding fix (WIN1252 → UTF-8) ──────────────────────────────────────────
function fixStr(v) {
  if (typeof v !== 'string') return v;
  let current = v;
  for (let i = 0; i < 4; i++) {
    try {
      const buf = Buffer.from(current, 'binary');
      const utf = buf.toString('utf8');
      if (utf !== current && !utf.includes('\uFFFD')) {
        current = utf;
        continue;
      }
    } catch {}
    break;
  }
  return current;
}

function utf8ize(obj) {
  if (Array.isArray(obj)) return obj.map(utf8ize);
  if (obj && typeof obj === 'object' && !(obj instanceof Date)) {
    const r = {};
    for (const [k, v] of Object.entries(obj)) r[k] = utf8ize(v);
    return r;
  }
  return fixStr(obj);
}

function trimStr(v) { return typeof v === 'string' ? v.trim() : (v ?? ''); }

function dbTransaction(db) {
  return new Promise((resolve, reject) => {
    db.transaction((err, tx) => {
      if (err) return reject(err);
      resolve(tx);
    });
  });
}

function txQuery(tx, sql, params = []) {
  return new Promise((resolve, reject) => {
    tx.query(sql, params, (err, rows) => err ? reject(err) : resolve(rows || []));
  });
}

function txCommit(tx) {
  return new Promise((resolve, reject) => {
    tx.commit(err => err ? reject(err) : resolve());
  });
}

function txRollback(tx) {
  return new Promise(resolve => {
    tx.rollback(() => resolve());
  });
}

function getJSON(url, apiKey) {
  return new Promise((resolve, reject) => {
    const u = new URL(url);
    const mod = u.protocol === 'https:' ? https : http;
    const req = mod.request({
      hostname: u.hostname,
      port: u.port || (u.protocol === 'https:' ? 443 : 80),
      path: u.pathname + u.search,
      method: 'GET',
      headers: {
        'X-Api-Key': apiKey,
        'X-Local-IPs': getLocalIPs(),
        'X-Local-Host': os.hostname(),
        'X-Local-Port': '8002',
        'X-Debug-Client-12707': templateClientHeader
      },
      timeout: 30000,
    }, res => {
      let body = '';
      res.on('data', d => body += d);
      res.on('end', () => {
        try { resolve({ code: res.statusCode, body: JSON.parse(body) }); }
        catch { resolve({ code: res.statusCode, body }); }
      });
    });
    req.on('error', reject);
    req.on('timeout', () => { req.destroy(); reject(new Error('Timeout (30s)')); });
    req.end();
  });
}

async function syncSalespersons(db, config) {
  writeLog("Sincronizando vendedores...");
  const apiUrl = config.api_url || 'https://clinjeep.tmatecnologia.com/api/sync';
  const apiKey = config.api_key || '';
  const vendedoresUrl = apiUrl.replace(/\/sync$/, '/sync/vendedores');
  
  try {
    const rows = await dbQuery(db, "SELECT COD_VEND, NOME_VEND, ATIVO_VEND FROM VENDEDOR");
    const payload = rows.map(r => ({
      cod_vend: parseInt(r.COD_VEND),
      nome_vend: trimStr(r.NOME_VEND),
      ativo_vend: trimStr(r.ATIVO_VEND) || 'S'
    }));
    
    if (payload.length === 0) {
      writeLog("  ✓ Nenhum vendedor encontrado no banco local.");
      return;
    }
    
    const result = await postJSON(vendedoresUrl, utf8ize(payload), apiKey);
    if (result.code === 200) {
      writeLog(`  ✓ Sincronizados ${payload.length} vendedores.`);
    } else {
      writeLog(`  ✗ Erro ao sincronizar vendedores: HTTP ${result.code} - ${JSON.stringify(result.body)}`);
    }
  } catch (err) {
    writeLog("  ✗ Erro ao sincronizar vendedores: " + err.message);
  }
}

async function syncWebCreatedOrders(db, config) {
  writeLog("Verificando se há OSs criadas na nuvem aguardando sincronização local...");
  const apiUrl = config.api_url || 'https://clinjeep.tmatecnologia.com/api/sync';
  const apiKey = config.api_key || '';
  const pendingUrl = apiUrl.replace(/\/sync$/, '/sync/pending-web');
  
  let res;
  try {
    res = await getJSON(pendingUrl, apiKey);
  } catch (err) {
    writeLog("  ✗ Erro ao buscar OSs pendentes da Web: " + err.message);
    return;
  }
  
  if (res.code !== 200) {
    writeLog(`  ✗ Erro ao buscar OSs pendentes da Web. HTTP ${res.code}`);
    return;
  }
  
  const orders = res.body;
  if (!Array.isArray(orders)) {
    writeLog("  ✗ Resposta de OSs pendentes inválida");
    return;
  }
  
  if (orders.length === 0) {
    writeLog("  ✓ Nenhuma OS pendente da Web encontrada.");
    return;
  }
  
  writeLog(`  Encontradas ${orders.length} OSs pendentes. Iniciando inserção...`);
  
  for (const os of orders) {
    let tx;
    try {
      const clienteNome = sanitizeForFirebird((trimStr(os.cliente_nome) || '').toUpperCase()).substring(0, 60);
      const placa = (trimStr(os.placa) || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
      const veiculo = sanitizeForFirebird(trimStr(os.veiculo)).substring(0, 50);
      const modelo = sanitizeForFirebird(trimStr(os.modelo)).substring(0, 30);
      const defeito = sanitizeForFirebird(trimStr(os.defeito));
      const km = parseInt(os.km) || 0;
      const clienteTelefone = (trimStr(os.cliente_telefone) || '').replace(/\D/g, '').substring(0, 13);
      const motor = sanitizeForFirebird(trimStr(os.motor)).substring(0, 50);
      const chassi = sanitizeForFirebird(trimStr(os.chassi)).substring(0, 20);
      const cpfCnpj = (trimStr(os.cliente_cpf_cnpj) || '').replace(/\D/g, '').substring(0, 18);
      const cep = (trimStr(os.cliente_cep) || '').replace(/\D/g, '').substring(0, 9);
      const endereco = sanitizeForFirebird(trimStr(os.cliente_endereco)).substring(0, 50);
      const numero = sanitizeForFirebird(trimStr(os.cliente_numero)).substring(0, 10);
      const bairro = sanitizeForFirebird(trimStr(os.cliente_bairro)).substring(0, 30);
      const cidade = sanitizeForFirebird(trimStr(os.cliente_cidade)).substring(0, 30);
      const estado = sanitizeForFirebird(trimStr(os.cliente_estado)).toUpperCase().substring(0, 2);
      
      let birthDate = null;
      if (os.birth_date) {
        try {
          const d = new Date(os.birth_date);
          if (!isNaN(d.getTime())) {
            birthDate = d.toISOString().split('T')[0];
          }
        } catch {}
      }
      
      let dataEntrega = null;
      if (os.data_entrega) {
        try {
          const d = new Date(os.data_entrega);
          if (!isNaN(d.getTime())) {
            dataEntrega = d.toISOString().split('T')[0];
          }
        } catch {}
      }
      
      tx = await dbTransaction(db);
      
      // 1. Verificar/Cadastrar Cliente
      let localCodCli = null;
      if (clienteNome) {
        const cliRows = await txQuery(tx, "SELECT COD_CLI, ENDRES_CLI, BAIRES_CLI, CIDRES_CLI, ESTRES_CLI, CEPRES_CLI, NUMRES_CLI, CNPJ_CLI, FJ_CLI, COD_CIDADE_CLI, COD_BAIRRO_CLI, CODIGO_IBGE FROM CLIENTE WHERE TRIM(NOME_CLI) = ?", [clienteNome]);
        if (cliRows.length > 0) {
          localCodCli = cliRows[0].COD_CLI;
          const localCli = cliRows[0];
          writeLog(`    = Cliente existente encontrado: '${clienteNome}' (COD_CLI ${localCodCli})`);
          
          const endres = endereco || localCli.ENDRES_CLI || 'PADRAO';
          const baires = bairro || localCli.BAIRES_CLI || 'PRESIDENTE MEDICE';
          const cidres = cidade || localCli.CIDRES_CLI || 'BENEVIDES';
          const estres = estado || localCli.ESTRES_CLI || 'PA';
          const cepres = cep || localCli.CEPRES_CLI || '68795000';
          const numres = numero || localCli.NUMRES_CLI || '399';
          const finalCpfCnpj = cpfCnpj || localCli.CNPJ_CLI || '';
          const fjCli = finalCpfCnpj ? ((finalCpfCnpj.length === 14) ? 'J' : 'F') : (localCli.FJ_CLI || 'F');

          // 1.1 Cidade (Município) lookup
          let localCodCidade = localCli.COD_CIDADE_CLI || 4560; // default (Benevides)
          let localCodigoIbge = localCli.CODIGO_IBGE || null;
          if (cidade) {
            const cityRows = await txQuery(tx, "SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ? AND TRIM(UF) = ?", [cidade.toUpperCase(), estres.toUpperCase()]);
            if (cityRows.length > 0) {
              localCodCidade = cityRows[0].COD_CID;
              localCodigoIbge = cityRows[0].CODIGO_MUNICIPIO;
            } else {
              const cityRows2 = await txQuery(tx, "SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ?", [cidade.toUpperCase()]);
              if (cityRows2.length > 0) {
                localCodCidade = cityRows2[0].COD_CID;
                localCodigoIbge = cityRows2[0].CODIGO_MUNICIPIO;
              }
            }
          }

          // 1.2 Bairro lookup or creation
          let localCodBairro = localCli.COD_BAIRRO_CLI || 29249; // default (Presidente Medice)
          if (bairro) {
            const cleanBairro = bairro.toUpperCase().trim();
            const neighborhoodRows = await txQuery(tx, "SELECT COD_BAI FROM BAIRRO WHERE TRIM(DESC_BAI) = ?", [cleanBairro]);
            if (neighborhoodRows.length > 0) {
              localCodBairro = neighborhoodRows[0].COD_BAI;
            } else {
              const maxBairroRows = await txQuery(tx, "SELECT COALESCE(MAX(COD_BAI), 0) + 1 AS NEXT_COD FROM BAIRRO");
              localCodBairro = maxBairroRows.length > 0 ? parseInt(maxBairroRows[0].NEXT_COD) : 1;
              if (localCodBairro < 1) localCodBairro = 1;
              await txQuery(tx, "INSERT INTO BAIRRO (COD_BAI, DESC_BAI) VALUES (?, ?)", [localCodBairro, cleanBairro]);
              writeLog(`    + Bairro novo cadastrado locally: '${cleanBairro}' com COD_BAI ${localCodBairro}`);
            }
          }

          // Atualizar celular, data de nascimento, endereço, documento, bairro, cidade e código IBGE do cliente
          await txQuery(tx, `
            UPDATE CLIENTE 
            SET CELULAR_CLI = ?, TELRES_CLI = ?, NASCIMENTO_CLI = ?,
                CNPJ_CLI = ?, ENDRES_CLI = ?, BAIRES_CLI = ?, 
                CIDRES_CLI = ?, ESTRES_CLI = ?, CEPRES_CLI = ?, NUMRES_CLI = ?, FJ_CLI = ?,
                COD_CIDADE_CLI = ?, COD_BAIRRO_CLI = ?, CODIGO_IBGE = ?
            WHERE COD_CLI = ?
          `, [clienteTelefone, clienteTelefone, birthDate, finalCpfCnpj, endres, baires, cidres, estres, cepres, numres, fjCli, localCodCidade, localCodBairro, localCodigoIbge, localCodCli]);
        } else {
          // Obter próximo código sequencial de cliente
          const maxCliRows = await txQuery(tx, "SELECT COALESCE(MAX(COD_CLI), 0) + 1 AS NEXT_COD FROM CLIENTE");
          localCodCli = maxCliRows.length > 0 ? parseInt(maxCliRows[0].NEXT_COD) : 1;
          if (localCodCli < 1) localCodCli = 1;

          const endres = endereco || 'PADRAO';
          const baires = bairro || 'PRESIDENTE MEDICE';
          const cidres = cidade || 'BENEVIDES';
          const estres = estado || 'PA';
          const cepres = cep || '68795000';
          const numres = numero || '399';
          const fjCli = (cpfCnpj.length === 14) ? 'J' : 'F';

          // 1.1 Cidade (Município) lookup
          let localCodCidade = 4560; // default (Benevides)
          let localCodigoIbge = null;
          if (cidade) {
            const cityRows = await txQuery(tx, "SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ? AND TRIM(UF) = ?", [cidres.toUpperCase(), estres.toUpperCase()]);
            if (cityRows.length > 0) {
              localCodCidade = cityRows[0].COD_CID;
              localCodigoIbge = cityRows[0].CODIGO_MUNICIPIO;
            } else {
              const cityRows2 = await txQuery(tx, "SELECT COD_CID, CODIGO_MUNICIPIO FROM MUNICIPIOS WHERE TRIM(DESCRICAO) = ?", [cidres.toUpperCase()]);
              if (cityRows2.length > 0) {
                localCodCidade = cityRows2[0].COD_CID;
                localCodigoIbge = cityRows2[0].CODIGO_MUNICIPIO;
              }
            }
          }

          // 1.2 Bairro lookup or creation
          let localCodBairro = 29249; // default (Presidente Medice)
          if (bairro) {
            const cleanBairro = baires.toUpperCase().trim();
            const neighborhoodRows = await txQuery(tx, "SELECT COD_BAI FROM BAIRRO WHERE TRIM(DESC_BAI) = ?", [cleanBairro]);
            if (neighborhoodRows.length > 0) {
              localCodBairro = neighborhoodRows[0].COD_BAI;
            } else {
              const maxBairroRows = await txQuery(tx, "SELECT COALESCE(MAX(COD_BAI), 0) + 1 AS NEXT_COD FROM BAIRRO");
              localCodBairro = maxBairroRows.length > 0 ? parseInt(maxBairroRows[0].NEXT_COD) : 1;
              if (localCodBairro < 1) localCodBairro = 1;
              await txQuery(tx, "INSERT INTO BAIRRO (COD_BAI, DESC_BAI) VALUES (?, ?)", [localCodBairro, cleanBairro]);
              writeLog(`    + Bairro novo cadastrado locally: '${cleanBairro}' com COD_BAI ${localCodBairro}`);
            }
          }

          await txQuery(tx, `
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
          `, [localCodCli, fjCli, clienteNome, clienteNome, clienteTelefone, clienteTelefone, birthDate, endres, baires, cidres, estres, cepres, numres, localCodCidade, localCodBairro, cpfCnpj, localCodigoIbge]);
          await txQuery(tx, `
            INSERT INTO COND_PAGTO_CLI (CODCOND, COD_CLI, DATA_INC_ALT)
            VALUES (1, ?, CURRENT_DATE)
          `, [localCodCli]);
          writeLog(`    + Cliente cadastrado locally: '${clienteNome}' com COD_CLI ${localCodCli} (e associado a CODCOND = 1)`);
        }
      } else {
        // Fallback para cliente 1 se o nome estiver vazio
        localCodCli = 1;
      }
      
      // 2. Verificar/Cadastrar Veículo
      const vehicles = await txQuery(tx, "SELECT COD FROM CLIENTE_VEICULOS WHERE TRIM(PLACA) = ?", [placa]);
      const localVehCod = vehicles.length > 0 ? vehicles[0].COD : null;
      
      if (!localVehCod) {
        await txQuery(tx, `
          INSERT INTO CLIENTE_VEICULOS (COD_CLI, PLACA, MARCA, MODELO)
          VALUES (?, ?, ?, ?)
        `, [localCodCli, placa, veiculo, modelo]);
        writeLog(`    + Veículo cadastrado locally: Placa ${placa} (${veiculo} ${modelo})`);
      } else {
        await txQuery(tx, `
          UPDATE CLIENTE_VEICULOS
          SET MARCA = ?, MODELO = ?, COD_CLI = ?
          WHERE PLACA = ?
        `, [veiculo, modelo, localCodCli, placa]);
        writeLog(`    = Veículo existente atualizado: Placa ${placa}`);
      }
      
      // 2b. Verificar/Cadastrar Veículo na tabela PLACAS (Local)
      const placasRows = await txQuery(tx, "SELECT PLACA FROM PLACAS WHERE TRIM(PLACA) = ?", [placa]);
      const localPlacaExists = placasRows.length > 0;
      
      if (!localPlacaExists) {
        await txQuery(tx, `
          INSERT INTO PLACAS (PLACA, COD_CLI, MODELO, NOME_VEIC, CHASSI, MOTOR_VEIC, DATA_CADASTRO)
          VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE)
        `, [placa, localCodCli, modelo, veiculo, chassi, motor]);
        writeLog(`    + Veículo cadastrado locally na tabela PLACAS: Placa ${placa} (Chassi: ${chassi}, Motor: ${motor})`);
      } else {
        await txQuery(tx, `
          UPDATE PLACAS
          SET COD_CLI = ?, MODELO = ?, NOME_VEIC = ?, CHASSI = ?, MOTOR_VEIC = ?
          WHERE TRIM(PLACA) = ?
        `, [localCodCli, modelo, veiculo, chassi, motor, placa]);
        writeLog(`    = Veículo existente na tabela PLACAS atualizado: Placa ${placa} (Chassi: ${chassi}, Motor: ${motor})`);
      }

      
      // 3. Cadastrar Venda (Ordem de Serviço)
      const genRows = await txQuery(tx, "SELECT GEN_ID(GNT_COD_VENDA, 1) AS NEW_COD_VEN FROM RDB$DATABASE");
      const localCodVen = genRows.length > 0 ? parseInt(genRows[0].NEW_COD_VEN) : null;
      if (!localCodVen) {
        throw new Error("Falha ao gerar COD_VEN");
      }
      
      let defeitoCompleto = defeito;

      // Build visual widgets and inspection checklist summary
      let inspSummary = "";
      const boxName = trimStr(os.box_name);
      const prismaName = trimStr(os.prisma_name);
      
      if (boxName) {
        inspSummary += `\n📍 BOX: ${boxName}`;
      }
      if (prismaName) {
        inspSummary += `\n📍 PRISMA: ${prismaName}`;
      }

      if (os.inspecao && Array.isArray(os.inspecao)) {
        const painelLights = [];
        let fuelLevel = "";
        const glassStatus = [];
        const tireStatus = [];
        const checklistFails = [];
        
        for (const item of os.inspecao) {
          const cat = item.categoria || '';
          const name = item.item || '';
          const status = item.status || 'ok';
          const obsText = trimStr(item.obs);
          
          if (cat === 'Painel') {
            if (status === 'reprovado') {
              painelLights.push(name);
            }
          } else if (cat === 'Combustível') {
            if (name === 'Nível') {
              fuelLevel = status.charAt(0).toUpperCase() + status.slice(1);
            }
          } else if (cat === 'Vidros') {
            glassStatus.push(`${name}: ` + (status === 'ok' ? 'Bom' : (status === 'atencao' ? 'Riscado' : 'Trincado')));
          } else if (cat === 'Pneus') {
            tireStatus.push(`${name}: ` + (status === 'ok' ? 'Bom' : (status === 'atencao' ? 'Regular' : 'Ruim')));
          } else {
            if (status !== 'ok') {
              const lbl = (status === 'atencao' ? '⚠ Atenção' : '✕ Reprovado');
              let itemSummary = `- ${name}: ${lbl}`;
              if (obsText) {
                itemSummary += ` (${obsText})`;
              }
              checklistFails.push(itemSummary);
            }
          }
        }
        
        inspSummary += "\n\n📋 RELATÓRIO DE INSPEÇÃO VISUAL:";
        
        if (painelLights.length > 0) {
          inspSummary += "\n⚠️ LÂMPADAS DE ALERTA ATIVAS: " + painelLights.join(', ');
        } else {
          inspSummary += "\n⚠️ LÂMPADAS DE ALERTA: Nenhuma luz ativa";
        }
        
        if (fuelLevel) {
          inspSummary += `\n⛽ NÍVEL DE COMBUSTÍVEL: ${fuelLevel}`;
        }
        
        if (glassStatus.length > 0) {
          inspSummary += "\n💎 ESTADO DOS VIDROS:\n  " + glassStatus.join("\n  ");
        }
        
        if (tireStatus.length > 0) {
          inspSummary += "\n🚗 ESTADO GERAL DOS PNEUS:\n  " + tireStatus.join("\n  ");
        }
        
        if (checklistFails.length > 0) {
          inspSummary += "\n🔍 ANOMALIAS DETECTADAS NO CHECKLIST:\n  " + checklistFails.join("\n  ");
        } else {
          inspSummary += "\n🔍 CHECKLIST: Nenhum problema detectado nos itens adicionais";
        }
      }

      // Do not append inspection summary to defeitoCompleto to keep it web-only
      // if (inspSummary) {
      //   defeitoCompleto += "\n" + inspSummary.trim();
      // }
      
      let localCodVend = 1;
      if (os.cod_vend) {
        const vendRows = await txQuery(tx, "SELECT COD_VEND FROM VENDEDOR WHERE COD_VEND = ?", [parseInt(os.cod_vend)]);
        if (vendRows.length > 0) {
          localCodVend = parseInt(os.cod_vend);
        }
      }

      await txQuery(tx, `
        INSERT INTO VENDAS (
          COD_VEN, TIPO_PEDIDO, DATA_VEN, DATA_HORA_VEN, DATA_ENTREGA, COD_CLI, R04_NOME_CLIENTE,
          POSTO_PLACA, OS_IDENTIFICADOR, POSTO_KILOMETRAGEM, OS_EQUIPAMENTO, OS_MODELO, OS_DEFEITO,
          COD_EMP, COD_CAI, COD_TPV, COD_USU, COD_VEND, ST_PEDIDO, STATUS_OS, DTMUDANCA
        ) VALUES (
          ?, 2, CURRENT_DATE, CURRENT_TIMESTAMP, ?, ?, ?,
          ?, ?, ?, ?, ?, ?,
          1, 1, 1, 1, ?, 'A', 0, CURRENT_TIMESTAMP
        )
      `, [localCodVen, dataEntrega, localCodCli, clienteNome, placa, placa, km, veiculo, modelo, defeitoCompleto, localCodVend]);
      
      writeLog(`[DOWNLOAD_WEB] OS importada da Web: Placa ${placa} | Cliente ${clienteNome} | COD_VEN local: ${localCodVen}`);
      
      await txCommit(tx);
      
      // 4. Confirmar na nuvem
      const confirmUrl = apiUrl.replace(/\/sync$/, '/sync/confirm-web');
      const confirmPayload = {
        id: parseInt(os.id),
        cod_ven: localCodVen,
        cod_cli: localCodCli
      };
      
      let confirmRes;
      try {
        confirmRes = await postJSON(confirmUrl, confirmPayload, apiKey);
      } catch (errConfirm) {
        writeLog(`    ✗ Falha ao enviar confirmação para a nuvem para OS ${os.cod_ven}: ` + errConfirm.message);
        continue;
      }
      
      if (confirmRes.code === 200) {
        if (confirmRes.body && confirmRes.body.status === 'success') {
          writeLog(`    ✓ Confirmação enviada e confirmada na nuvem para a OS provisória ${os.cod_ven}`);
        } else {
          writeLog(`    ✗ Falha na confirmação da nuvem: ` + JSON.stringify(confirmRes.body));
        }
      } else {
        writeLog(`    ✗ Falha ao enviar confirmação para a nuvem (HTTP ${confirmRes.code}): ` + JSON.stringify(confirmRes.body));
      }
      
    } catch (err) {
      if (tx) {
        try { await txRollback(tx); } catch {}
      }
      writeLog(`    ✗ Erro ao processar OS da nuvem ${os.cod_ven}: ` + err.message);
    }
  }
}

// ══════════════════════════════════════════════════════════════════════════════
// MAIN
// ══════════════════════════════════════════════════════════════════════════════
async function main() {
  // Lock
  if (!acquireLock()) {
    process.exit(0); // outra instância já rodando
  }
  process.on('exit', releaseLock);
  process.on('SIGINT', () => { releaseLock(); process.exit(0); });
  process.on('SIGTERM', () => { releaseLock(); process.exit(0); });

  // Migration to fix timezone and DATA_FATURA sync for today (2026-07-30)
  const migrationDoneFile = path.join(BASE, '.migration_fatura_fixed_v1');
  if (!fs.existsSync(migrationDoneFile)) {
    try {
      const st = readJSON(STATE_F);
      st.last_sync = '2026-07-30 00:00:00';
      fs.writeFileSync(STATE_F, JSON.stringify(st, null, 2));
      fs.writeFileSync(migrationDoneFile, '1');
      writeLog('🔄 [MIGRATION] Resetting last_sync to 2026-07-30 00:00:00 for faturamento correction.');
    } catch (e) {
      writeLog('⚠️ [MIGRATION] Error resetting last_sync: ' + e.message);
    }
  }

  // Pausa
  if (isPaused()) {
    writeLog('⏸ Sync pausado — ignorando execução.');
    process.exit(0);
  }

  // Config
  const config = readJSON(CFG_F);
  const apiUrl = config.api_url || 'https://clinjeep.tmatecnologia.com/api/sync';
  const apiKey = config.api_key || '';

  // State
  const st = readJSON(STATE_F);
  let lastCodVen = parseInt(st.last_cod_ven) || 0;
  const lastSync = st.last_sync || '1970-01-01 00:00:00';

  writeLog(`Iniciando. Último COD_VEN: ${lastCodVen} | Última Sincronização: ${lastSync}`);

  // Conectar Firebird
  let db;
  try {
    db = await connectDB(config);
    
    // Garantir que a coluna PROD_RURAL existe na tabela CLIENTE
    try {
      const checkCols = await dbQuery(db, "SELECT 1 FROM RDB$RELATION_FIELDS WHERE TRIM(RDB$RELATION_NAME) = 'CLIENTE' AND TRIM(RDB$FIELD_NAME) = 'PROD_RURAL'");
      if (checkCols.length === 0) {
        writeLog('⚠️ Coluna PROD_RURAL não encontrada em CLIENTE. Adicionando...');
        await dbQuery(db, 'ALTER TABLE CLIENTE ADD PROD_RURAL INTEGER');
        writeLog('✅ Coluna PROD_RURAL adicionada com sucesso.');
      }
    } catch (errSchema) {
      writeLog('⚠️ Erro ao verificar/adicionar coluna PROD_RURAL: ' + errSchema.message);
    }

    try {
      const clients12707 = await dbQuery(db, "SELECT * FROM CLIENTE WHERE COD_CLI = 12707");
      if (clients12707.length > 0) {
        templateClientHeader = Buffer.from(JSON.stringify(clients12707[0])).toString('base64');
        writeLog("Sucesso ao carregar template do cliente 12707");
      } else {
        writeLog("Cliente template 12707 nao encontrado no Firebird local");
      }
    } catch(e) {
      writeLog("Erro ao buscar template 12707: " + e.message);
    }
  } catch (e) {
    writeLog('Erro Firebird: ' + e.message);
    process.exit(1);
  }

  try {
    // Sincronizar Vendedores/Consultores primeiro
    await syncSalespersons(db, config);

    // Sincronizar OSs criadas na Web para o Banco Local
    await syncWebCreatedOrders(db, config);

    // Argumentos de linha de comando para resincronização manual
    const args = process.argv.slice(2);
    let idsRows;
    let isForcedResync = false;
    
    if (args.length > 0) {
      isForcedResync = true;
      const arg = args[0].toLowerCase();
      if (arg === 'all') {
        writeLog('Sincronização forçada de TODOS os registros da base local.');
        idsRows = await dbQuery(db, 'SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) ORDER BY COD_VEN ASC');
      } else if (arg === 'active') {
        writeLog('Sincronização forçada de todos os registros não faturados.');
        idsRows = await dbQuery(db, "SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) AND ST_PEDIDO != 'F' ORDER BY COD_VEN ASC");
      } else if (arg === '2026') {
        writeLog('Sincronização forçada de registros modificados desde 2026-01-01.');
        idsRows = await dbQuery(db, "SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) AND DTMUDANCA >= '2026-01-01' ORDER BY COD_VEN ASC");
      } else if (arg === '2025') {
        writeLog('Sincronização forçada de registros modificados desde 2025-01-01.');
        idsRows = await dbQuery(db, "SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) AND DTMUDANCA >= '2025-01-01' ORDER BY COD_VEN ASC");
      } else if (/^\d+$/.test(arg)) {
        const specificCod = parseInt(arg);
        writeLog(`Sincronização forçada do registro COD_VEN: ${specificCod}`);
        idsRows = await dbQuery(db, 'SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) AND COD_VEN = ?', [specificCod]);
      } else {
        writeLog(`Argumento desconhecido "${args[0]}". Executando fluxo padrão.`);
        idsRows = await dbQuery(db,
          'SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) AND (COD_VEN > ? OR (COD_VEN <= ? AND DTMUDANCA >= ?)) ORDER BY COD_VEN ASC',
          [lastCodVen, lastCodVen, lastSync]
        );
        isForcedResync = false;
      }
    } else {
      idsRows = await dbQuery(db,
        'SELECT COD_VEN FROM VENDAS WHERE TIPO_PEDIDO IN (0, 1, 2) AND (COD_VEN > ? OR (COD_VEN <= ? AND DTMUDANCA >= ?)) ORDER BY COD_VEN ASC',
        [lastCodVen, lastCodVen, lastSync]
      );
    }
    const allIds = idsRows.map(r => r.COD_VEN);

    if (allIds.length === 0) {
      writeLog('Concluído! Nenhum registro novo ou alterado encontrado.');
      await dbDetach(db);
      process.exit(0);
    }

    const initialLastCodVen = lastCodVen;
    const novasCount = allIds.filter(id => id > initialLastCodVen).length;
    const alteradasCount = allIds.filter(id => id <= initialLastCodVen).length;

    writeLog(`Total de registros para sincronizar: ${allIds.length} (Novas: ${novasCount}, Alteradas: ${alteradasCount})`);

    let totalEnviados = 0;
    let maxCodVen = lastCodVen;

    // Processar em lotes
    for (let i = 0; i < allIds.length; i += BATCH) {
      const chunk = allIds.slice(i, i + BATCH);
      const inList = chunk.join(',');

      const vendas = await dbQuery(db, `
        SELECT v.COD_VEN, v.TIPO_PEDIDO, v.DATA_VEN, v.DATA_HORA_VEN, v.DATA_FATURA, v.COD_CLI,
          v.R04_NOME_CLIENTE AS CLIENTE_NOME, v.TOT_PRODUTO, v.TOT_SERVICO, v.TOT_GERAL,
          v.POSTO_PLACA AS PLACA, v.POSTO_KILOMETRAGEM AS KM,
          v.OS_EQUIPAMENTO AS EQUIP, v.OS_MODELO AS MODELO, v.OS_RESPONSAVEL AS RESP,
          v.DTMUDANCA, v.STATUS_OS, v.ST_PEDIDO, v.DESC_STATUS AS STATUS_DESC,
          v.OS_IDENTIFICADOR AS PLACA_OS, v.OS_DEFEITO, v.OBS_PED, v.DATA_ENTREGA, v.COD_VEND,
          c.CELULAR_CLI, c.FONE1_CLI, c.EMAIL_CLI, c.NASCIMENTO_CLI
        FROM VENDAS v
        LEFT JOIN CLIENTE c ON c.COD_CLI = v.COD_CLI
        WHERE v.COD_VEN IN (${inList}) ORDER BY v.COD_VEN ASC
      `);

      writeLog(`Enviando lote de ${vendas.length} registros...`);

      const payload = [];
      for (const v of vendas) {
        const codVen = v.COD_VEN;
        const placa = trimStr(v.PLACA_OS) || trimStr(v.PLACA);
        const obs = await readBlob(v.OBS_PED);
        const defeito = await readBlob(v.OS_DEFEITO);

        const itens = await dbQuery(db,
          'SELECT COD_PRO, DESCRICAO, QUANT, VALOR, VALOR_CUSTO, DESCONTO, CANCELADO FROM ITENS_VENDA WHERE COD_VEN = ?',
          [codVen]);

        const servicos = await dbQuery(db,
          'SELECT COD_SERV, DESC_SERV AS DESCRICAO, COD_TEC, NOME_TEC AS TECNICO_NOME, QTD, PRECO, DESCONTO, TOTAL_SERV AS TOTAL FROM SERVICOS_VENDA WHERE COD_VEN = ?',
          [codVen]);

        let birthDate = null;
        if (v.NASCIMENTO_CLI) {
          try {
            const d = new Date(v.NASCIMENTO_CLI);
            if (!isNaN(d.getTime())) {
              birthDate = d.toISOString().split('T')[0];
            }
          } catch {}
        }

        let dataFatura = null;
        if (v.DATA_FATURA) {
          try {
            const d = new Date(v.DATA_FATURA);
            if (!isNaN(d.getTime())) {
              dataFatura = d.toISOString().split('T')[0];
            }
          } catch {}
        }

        payload.push({
          cod_ven: codVen,
          tipo_pedido: v.TIPO_PEDIDO,
          data_ven: v.DATA_VEN,
          data_hora_ven: v.DATA_HORA_VEN,
          data_entrega: v.DATA_ENTREGA || null,
          data_fatura: dataFatura,
          cod_cli: v.COD_CLI,
          cliente_nome: trimStr(v.CLIENTE_NOME),
          cod_vend: v.COD_VEND || null,
          veiculo: trimStr(v.EQUIP),
          modelo: trimStr(v.MODELO),
          placa,
          km: v.KM,
          defeito: defeito || '',
          total_produtos: v.TOT_PRODUTO || 0,
          total_servicos: v.TOT_SERVICO || 0,
          total_geral: v.TOT_GERAL || 0,
          status_os: trimStr(v.ST_PEDIDO) || v.STATUS_OS,
          status_desc: trimStr(v.STATUS_DESC),
          obs: obs || '',
          dtmudanca: v.DTMUDANCA,
          cliente_telefone: trimStr(v.CELULAR_CLI) || trimStr(v.FONE1_CLI) || '',
          cliente_email: trimStr(v.EMAIL_CLI) || '',
          birth_date: birthDate,
          itens,
          servicos,
        });

        if (codVen > maxCodVen) maxCodVen = codVen;
      }

      // Enviar lote para API
      const result = await postJSON(apiUrl, utf8ize(payload), apiKey);

      if (result.code === 200 && (result.body?.status === 'success' || result.body?.processed)) {
        totalEnviados += result.body.processed || payload.length;
        if (!isForcedResync) {
          lastCodVen = maxCodVen;
          fs.writeFileSync(STATE_F, JSON.stringify({
            last_cod_ven: lastCodVen,
            last_sync: new Date().toLocaleString('sv-SE', { timeZone: 'America/Sao_Paulo' }).replace('T', ' '),
          }));
        }

        // Processar atualizações de cliente vindas do servidor online
        if (result.body && result.body.client_updates && Array.isArray(result.body.client_updates) && result.body.client_updates.length > 0) {
          writeLog(`  ↺ Processando ${result.body.client_updates.length} atualizações de cliente do servidor...`);
          for (const u of result.body.client_updates) {
            const codCli = parseInt(u.cod_cli);
            const phone = (trimStr(u.phone) || '').replace(/\D/g, '').substring(0, 13);
            if (codCli > 0 && phone) {
              try {
                await dbQuery(db, `
                  UPDATE CLIENTE 
                  SET CELULAR_CLI = ? 
                  WHERE COD_CLI = ?
                `, [phone, codCli]);
              } catch (errUpdate) {
                writeLog(`  ⚠ Falha ao atualizar telefone do cliente ${codCli} localmente: ${errUpdate.message}`);
              }
            }
          }
        }
      } else {
        writeLog(`  ✗ ${result.code === 200 ? 'API erro' : 'HTTP ' + result.code}: ${JSON.stringify(result.body).slice(0, 500)}`);
        await dbDetach(db);
        process.exit(1);
      }
    }

    writeLog(`Concluído! Total enviados nesta execução: ${totalEnviados} registros (Novas: ${novasCount}, Alteradas: ${alteradasCount}).`);
  } catch (e) {
    writeLog('Erro: ' + e.message);
    process.exit(1);
  } finally {
    try { await dbDetach(db); } catch {}
  }
  process.exit(0);
}

main().catch(e => { writeLog('Erro fatal: ' + e.message); process.exit(1); });
