// painel_server.js
// Servidor local do Painel de Sincronização - Altacomerce → Nuvem
// Acesso: http://localhost:8002 ou http://NOME-DO-PC:8002 ou http://IP:8002

const http = require('http');
const fs   = require('fs');
const path = require('path');
const { spawn } = require('child_process');
const os   = require('os');

// ── Proteção contra crashes ─────────────────────────────────────────────────
const CRASH_LOG = path.join(__dirname, 'crash.log');
function logCrash(type, err) {
  const ts = new Date().toISOString();
  const msg = `[${ts}] ${type}: ${err?.stack || err?.message || err}\n`;
  try { fs.appendFileSync(CRASH_LOG, msg); } catch {}
  console.error(msg);
}
process.on('uncaughtException', (err) => {
  logCrash('UNCAUGHT_EXCEPTION', err);
  // NÃO derrubar o servidor — manter rodando
});
process.on('unhandledRejection', (reason) => {
  logCrash('UNHANDLED_REJECTION', reason);
});

const PORT      = 8002;
const BASE_DIR  = __dirname;
const CONFIG_F  = path.join(BASE_DIR, 'local_config.json');
const STATE_F   = path.join(BASE_DIR, 'sync_state.json');
const LOG_F     = path.join(BASE_DIR, 'sync.log');
const PAUSE_F   = path.join(BASE_DIR, 'pause_state.json');
const SYNC_SCRIPT = path.join(BASE_DIR, 'sync_agent.js');

// ── Helpers ──────────────────────────────────────────────────────────────────

function readJSON(file, fallback = {}) {
  try { return JSON.parse(fs.readFileSync(file, 'utf8')); }
  catch { return fallback; }
}

function readLastLines(file, n = 60) {
  try {
    const stat = fs.statSync(file);
    // Para arquivos grandes (>500KB), ler apenas os últimos 200KB
    const MAX_READ = 200 * 1024;
    let txt;
    if (stat.size > MAX_READ) {
      const fd = fs.openSync(file, 'r');
      const buf = Buffer.alloc(MAX_READ);
      fs.readSync(fd, buf, 0, MAX_READ, stat.size - MAX_READ);
      fs.closeSync(fd);
      txt = buf.toString('utf8');
      // Descartar primeira linha (possivelmente cortada)
      const firstNl = txt.indexOf('\n');
      if (firstNl > -1) txt = txt.slice(firstNl + 1);
    } else {
      txt = fs.readFileSync(file, 'utf8');
    }
    const lines = txt.split('\n').filter(l => l.trim());
    return lines.slice(-n);
  } catch { return []; }
}

function isPaused() {
  if (!fs.existsSync(PAUSE_F)) return false;
  const p = readJSON(PAUSE_F);
  if (!p.paused) return false;
  if (!p.until) return true; // indefinido
  return new Date(p.until) > new Date(); // ainda dentro do prazo
}

function getPauseState() {
  if (!fs.existsSync(PAUSE_F)) return { paused: false };
  const p = readJSON(PAUSE_F);
  if (!p.paused) return { paused: false };
  if (p.until && new Date(p.until) <= new Date()) {
    fs.unlinkSync(PAUSE_F); // expirou
    return { paused: false };
  }
  return p;
}

function getNetworkIPs() {
  const ifaces = os.networkInterfaces();
  const ips = [];
  for (const iface of Object.values(ifaces)) {
    for (const i of iface) {
      if (i.family === 'IPv4' && !i.internal) ips.push(i.address);
    }
  }
  return ips;
}

let tenantInfo = { tenant_name: 'Altacomerce Sync', logo_url: '' };
let lastTenantFetch = 0;

function fetchTenantInfo() {
  const config = readJSON(CONFIG_F);
  if (!config.api_url || !config.api_key) return;

  let cleanUrl = config.api_url.replace(/\/+$/, '');
  const url = `${cleanUrl}/info`;
  const headers = { 
    'X-Api-Key': config.api_key,
    'X-Local-IPs': getNetworkIPs().join(','),
    'X-Local-Host': os.hostname(),
    'X-Local-Port': PORT.toString()
  };

  try {
    const parsedUrl = new URL(url);
    const protocol = parsedUrl.protocol === 'https:' ? require('https') : require('http');

    const req = protocol.get(url, { headers, timeout: 5000 }, (res) => {
      let data = '';
      res.on('data', chunk => data += chunk);
      res.on('end', () => {
        try {
          if (res.statusCode === 200) {
            const info = JSON.parse(data);
            if (info.tenant_name) {
              tenantInfo.tenant_name = info.tenant_name;
              if (info.logo_path) {
                tenantInfo.logo_url = parsedUrl.origin + info.logo_path;
              } else {
                tenantInfo.logo_url = '';
              }
            }
          }
        } catch (e) {
          console.error('[TenantInfo] Erro parsing info:', e.message);
        }
      });
    });
    req.on('error', (e) => {
      console.error('[TenantInfo] Erro request info:', e.message);
    });
    req.on('timeout', () => {
      req.destroy();
    });
  } catch (err) {
    console.error('[TenantInfo] URL inválida:', err.message);
  }
}

function downloadSyncAgentUpdate() {
  const config = readJSON(CONFIG_F);
  if (!config.api_url) return;
  
  let cleanUrl = config.api_url.replace(/\/+$/, '');
  const url = `${cleanUrl}/update/sync_agent`;
  
  try {
    const parsedUrl = new URL(url);
    const protocol = parsedUrl.protocol === 'https:' ? require('https') : require('http');
    
    const req = protocol.get(url, (res) => {
      if (res.statusCode !== 200) return;
      
      const chunks = [];
      res.on('data', chunk => chunks.push(chunk));
      res.on('end', () => {
        const content = Buffer.concat(chunks).toString('utf8');
        // Apenas salvar se o arquivo parecer válido e tiver as assinaturas de script
        if (content.includes('async function main') && content.includes('process.exit')) {
          fs.writeFileSync(SYNC_SCRIPT, content, 'utf8');
          console.log('[AutoUpdate] sync_agent.js atualizado com sucesso via painel_server.');
        }
      });
    });
    req.on('error', () => {});
    req.on('timeout', () => req.destroy());
  } catch {}
}

function maybeFetchTenantInfo() {
  const now = Date.now();
  if (now - lastTenantFetch > 5 * 60 * 1000) { // 5 minutos
    lastTenantFetch = now;
    fetchTenantInfo();
    downloadSyncAgentUpdate();
  }
}

// Analisa linhas do log e extrai sessões com OS enviadas
function parseLog() {
  const lines = readLastLines(LOG_F, 4000);
  const sessions = [];
  let current = null;

  for (const line of lines) {
    const mStart = line.match(/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] Iniciando\..*COD_VEN:\s*(\d+)/);
    if (mStart) {
      current = { ts: mStart[1], lastCod: parseInt(mStart[2]), sent: 0, error: null, success: false, novas: 0, alteradas: 0 };
      continue;
    }
    if (!current) continue;

    const mSync = line.match(/Total de registros para sincronizar: (\d+) \(Novas: (\d+), Alteradas: (\d+)\)/);
    if (mSync) {
      current.sent = parseInt(mSync[1]);
      current.novas = parseInt(mSync[2]);
      current.alteradas = parseInt(mSync[3]);
      continue;
    }

    const mOk = line.match(/Total acumulado: (\d+)/);
    if (mOk) { current.sent = parseInt(mOk[1]); current.success = true; continue; }

    if (line.includes('Nenhum registro')) {
      if (!current.error) current.success = true;
      sessions.push(current); current = null; continue;
    }

    const mEnd = line.match(/Total enviados.*?: (\d+)(?:\s*.*?Novas:\s*(\d+),\s*Alteradas:\s*(\d+))?/) ||
                 line.match(/Total de registros enviados:\s*(\d+)(?:\s*.*?Novas:\s*(\d+),\s*Alteradas:\s*(\d+))?/);
    if (mEnd) {
      current.sent = parseInt(mEnd[1]);
      if (mEnd[2]) {
        current.novas = parseInt(mEnd[2]);
        current.alteradas = parseInt(mEnd[3]);
      }
      current.success = true;
      sessions.push(current); current = null; continue;
    }

    if (line.match(/Erro Firebird|HTTP [^2]\d\d|JSON:|API erro/)) {
      current.error = line.replace(/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] /, '');
      sessions.push(current); current = null; continue;
    }
  }
  if (current) sessions.push(current);
  return sessions;
}

function parseDownloads() {
  const lines = readLastLines(LOG_F, 4000);
  const downloads = [];
  for (const line of lines) {
    const m = line.match(/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \[DOWNLOAD_WEB\] OS importada da Web: Placa (.*?) \| Cliente (.*?) \| COD_VEN local: (\d+)/);
    if (m) {
      downloads.push({
        ts: m[1],
        placa: m[2].trim(),
        cliente: m[3].trim(),
        cod_ven: parseInt(m[4])
      });
    }
  }
  return downloads.slice(-40).reverse();
}

function calcStats(sessions) {
  const now = new Date();
  const startDay   = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  const startWeek  = new Date(now); startWeek.setDate(now.getDate() - 7);
  const startMonth = new Date(now.getFullYear(), now.getMonth(), 1);

  let todayCount = 0, weekCount = 0, monthCount = 0, totalCount = 0, errors = 0;
  let lastSuccess = null;

  for (const s of sessions) {
    const d = new Date(s.ts.replace(' ', 'T'));
    if (s.error) errors++;
    if (s.sent > 0) {
      totalCount += s.sent;
      if (d >= startMonth) monthCount += s.sent;
      if (d >= startWeek)  weekCount  += s.sent;
      if (d >= startDay)   todayCount += s.sent;
      if (!lastSuccess || d > new Date(lastSuccess.ts.replace(' ', 'T'))) lastSuccess = s;
    }
  }
  return { todayCount, weekCount, monthCount, totalCount, errors, lastSuccess };
}

function recentSends(sessions, limit = 50) {
  return sessions
    .filter(s => s.sent > 0 || s.error)
    .slice(-limit)
    .reverse();
}

function allErrors(sessions, limit = 20) {
  return sessions.filter(s => s.error).slice(-limit).reverse();
}

let syncRunning = false;

function forceSync(cb) {
  if (syncRunning) return cb({ running: true, code: null, output: 'Sincronização já em andamento...' });
  syncRunning = true;

  let child;
  try {
    child = spawn(process.execPath, [SYNC_SCRIPT], {
      cwd: BASE_DIR,
      stdio: ['ignore', 'pipe', 'pipe'],
      windowsHide: true,
    });
  } catch (err) {
    syncRunning = false;
    return cb({ running: false, code: -1, output: 'Erro ao iniciar sync: ' + err.message });
  }

  let out = '';
  let done = false;
  function finish(result) {
    if (done) return;
    done = true;
    syncRunning = false;
    cb(result);
  }

  child.stdout.on('data', d => { out += d.toString(); });
  child.stderr.on('data', d => { out += d.toString(); });
  child.on('close', code => { finish({ running: false, code, output: out.slice(-3000) }); });
  child.on('error', err  => { finish({ running: false, code: -1, output: 'Erro: ' + err.message }); });
}

let autoSyncTimer = null;
function startAutoSync() {
  if (autoSyncTimer) {
    clearInterval(autoSyncTimer);
    autoSyncTimer = null;
  }
  
  const config = readJSON(CONFIG_F);
  const intervalMinutes = parseInt(config.sync_interval) || 2; // padrão 2 minutos
  
  if (intervalMinutes <= 0) {
    console.log(`[AutoSync] Sincronização automática desativada (intervalo <= 0).`);
    return;
  }
  
  console.log(`[AutoSync] Sincronização automática agendada a cada ${intervalMinutes} minutos.`);
  
  autoSyncTimer = setInterval(() => {
    if (isPaused()) {
      console.log(`[AutoSync] Execução ignorada (agente pausado).`);
      return;
    }
    if (syncRunning) {
      console.log(`[AutoSync] Execução ignorada (já há um sync ativo).`);
      return;
    }
    
    console.log(`[AutoSync] Iniciando sincronização em segundo plano...`);
    forceSync((result) => {
      console.log(`[AutoSync] Concluído com código: ${result.code}`);
    });
  }, intervalMinutes * 60 * 1000);
}

// ── Servidor HTTP ─────────────────────────────────────────────────────────────

function jsonRes(res, data, code = 200) {
  const body = JSON.stringify(data);
  res.writeHead(code, {
    'Content-Type': 'application/json; charset=utf-8',
    'Access-Control-Allow-Origin': '*',
    'Content-Length': Buffer.byteLength(body),
  });
  res.end(body);
}

const server = http.createServer((req, res) => {
  try {
  const url = new URL(req.url, `http://localhost:${PORT}`);
  const p = url.pathname;

  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Api-Key, Authorization');
  if (req.method === 'OPTIONS') { res.writeHead(204); return res.end(); }

  // ── Painel HTML embutido ──────────────────────────────────────────────────
  if (req.method === 'GET' && p === '/') {
    const htmlFile = path.join(BASE_DIR, 'painel_local.html');
    if (fs.existsSync(htmlFile)) {
      res.writeHead(200, {
      'Content-Type': 'text/html; charset=utf-8',
      'Cache-Control': 'no-store, no-cache, must-revalidate',
      'Pragma': 'no-cache',
    });
    return res.end(fs.readFileSync(htmlFile));
    }
    res.writeHead(404); return res.end('painel_local.html not found');
  }

  // ── GET /api/status ──────────────────────────────────────────────────────
  if (req.method === 'GET' && p === '/api/status') {
    maybeFetchTenantInfo();
    const state    = readJSON(STATE_F);
    const config   = readJSON(CONFIG_F);
    const sessions = parseLog();
    const stats    = calcStats(sessions);
    const recent   = recentSends(sessions, 60);
    const errs     = allErrors(sessions, 20);
    const logs     = readLastLines(LOG_F, 100);
    const downloads = parseDownloads();

    return jsonRes(res, {
      state,
      downloads,
      config: { 
        api_url: config.api_url, 
        tenant_id: config.tenant_id, 
        db_path: config.db_path,
        sync_interval: parseInt(config.sync_interval) || 2
      },
      stats,
      recent,
      errors: errs,
      logs,
      syncRunning,
      pause: getPauseState(),
      hostname: os.hostname(),
      ips: getNetworkIPs(),
      serverTime: new Date().toLocaleString('pt-BR', { timeZone: 'America/Sao_Paulo' }),
      tenant_name: tenantInfo.tenant_name,
      logo_url: tenantInfo.logo_url
    });
  }

  // ── GET /api/logs?n=N ────────────────────────────────────────────────────
  if (req.method === 'GET' && p === '/api/logs') {
    const n = Math.min(parseInt(url.searchParams.get('n') || '200'), 2000);
    return jsonRes(res, { lines: readLastLines(LOG_F, n) });
  }

  // ── POST /api/sync ────────────────────────────────────────────────────────
  if (req.method === 'POST' && p === '/api/sync') {
    forceSync(result => jsonRes(res, result));
    return;
  }

  // ── POST /api/pause ───────────────────────────────────────────────────────
  if (req.method === 'POST' && p === '/api/pause') {
    let body = '';
    req.on('data', d => body += d);
    req.on('end', () => {
      try {
      const payload = (() => { try { return JSON.parse(body); } catch { return {}; } })();
      // minutes: number → pausa temporária | null/0 → pausa indefinida
      const minutes = payload.minutes ? parseInt(payload.minutes) : null;
      const until   = minutes ? new Date(Date.now() + minutes * 60000).toISOString() : null;
      const state = {
        paused: true,
        until,
        paused_at: new Date().toISOString(),
        reason: payload.reason || 'Manual',
      };
      fs.writeFileSync(PAUSE_F, JSON.stringify(state, null, 2));
      jsonRes(res, { ok: true, pause: state });
      } catch (err) { logCrash('PAUSE_ERROR', err); jsonRes(res, { error: err.message }, 500); }
    });
    return;
  }

  // ── POST /api/resume ──────────────────────────────────────────────────────
  if (req.method === 'POST' && p === '/api/resume') {
    if (fs.existsSync(PAUSE_F)) fs.unlinkSync(PAUSE_F);
    jsonRes(res, { ok: true, paused: false });
    return;
  }

  // ── POST /api/reset ───────────────────────────────────────────────────────
  if (req.method === 'POST' && p === '/api/reset') {
    let body = '';
    req.on('data', d => body += d);
    req.on('end', () => {
      try {
      const payload = (() => { try { return JSON.parse(body); } catch { return {}; } })();
      const newState = { last_cod_ven: payload.cod_ven ?? 0, last_sync: '1970-01-01 00:00:00' };
      fs.writeFileSync(STATE_F, JSON.stringify(newState, null, 2));
      jsonRes(res, { ok: true, state: newState });
      } catch (err) { logCrash('RESET_ERROR', err); jsonRes(res, { error: err.message }, 500); }
    });
    return;
  }

  // ── GET /api/config ───────────────────────────────────────────────────────
  if (req.method === 'GET' && p === '/api/config') {
    return jsonRes(res, readJSON(CONFIG_F));
  }

  // ── POST /api/config ──────────────────────────────────────────────────────
  if (req.method === 'POST' && p === '/api/config') {
    let body = '';
    req.on('data', d => body += d);
    req.on('end', () => {
      try {
      const cfg = (() => { try { return JSON.parse(body); } catch { return null; } })();
      if (!cfg) return jsonRes(res, { error: 'JSON inválido' }, 400);
      fs.writeFileSync(CONFIG_F, JSON.stringify(cfg, null, 4));
      startAutoSync(); // Reinicia o timer com o novo intervalo
      jsonRes(res, { ok: true });
      } catch (err) { logCrash('CONFIG_SAVE_ERROR', err); jsonRes(res, { error: err.message }, 500); }
    });
    return;
  }

  res.writeHead(404); res.end('Not found');
  } catch (err) {
    logCrash('REQUEST_ERROR', err);
    try { if (!res.headersSent) { res.writeHead(500); res.end(JSON.stringify({ error: 'Internal server error' })); } } catch {}
  }
});

server.on('error', (err) => {
  logCrash('SERVER_ERROR', err);
  if (err.code === 'EADDRINUSE') {
    console.error(`\n  [ERRO] Porta ${PORT} já está em uso!`);
    console.error('  Outra instância pode estar rodando.\n');
  }
});

server.listen(PORT, '0.0.0.0', () => {
  startAutoSync(); // Inicia o timer do auto-sync no boot do servidor local
  const ips = getNetworkIPs();
  console.log('\n=========================================');
  console.log('  Painel Local - Altacomerce Sync');
  console.log('=========================================');
  console.log(`  Local : http://localhost:${PORT}`);
  for (const ip of ips) console.log(`  Rede  : http://${ip}:${PORT}`);
  console.log(`  PC    : http://${os.hostname()}:${PORT}`);
  console.log('=========================================\n');
});
