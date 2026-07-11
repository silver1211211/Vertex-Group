#!/usr/bin/env node
// scripts/dev.js
//
// "npm run dev" for the Vertex Group PHP/MySQL site.
//
// This project has no frontend build step — it's a plain PHP + MySQL
// site served by Apache via Laragon. This script does not build or
// bundle anything. It:
//   1. Starts Laragon's MySQL (mysqld) if it isn't already running.
//   2. Starts Laragon's Apache (httpd), using Laragon's own config
//      chain, if it isn't already running.
//   3. Verifies the site actually responds at http://vertex-group.test/
//      (Laragon's auto-generated vhost for this exact project folder),
//      with a fallback check that isolates "Apache/vhost is fine, but
//      the hostname doesn't resolve on this machine yet" from a real
//      failure, since fixing hostname resolution requires a one-time
//      admin step this script cannot perform itself (see below).
//
// Both services are started detached — they keep running as ordinary
// background Windows processes after this command exits, the same way
// they already were before this script touched anything. Re-running
// `npm run dev` at any time is safe and idempotent: it only starts
// what isn't already running, then re-verifies.

const { spawn } = require('child_process');
const { existsSync, readdirSync, mkdirSync, openSync } = require('fs');
const net = require('net');
const http = require('http');
const path = require('path');

const LARAGON_ROOT = 'C:/laragon';
const SITE_HOST = 'vertex-group.test';
const SITE_URL = `http://${SITE_HOST}/`;
const LOG_DIR = path.join(__dirname, '.dev-logs');

function log(msg) {
  console.log(msg);
}

// Laragon periodically ships new Apache/MySQL point releases under a
// versioned folder name (e.g. httpd-2.4.66-...). Auto-detect the
// installed version instead of hardcoding it, so this script doesn't
// silently break on the next Laragon update.
function findVersionedDir(parent, prefix) {
  if (!existsSync(parent)) return null;
  const match = readdirSync(parent).find((name) => name.startsWith(prefix));
  return match ? path.join(parent, match) : null;
}

function isPortOpen(port, host = '127.0.0.1', timeoutMs = 800) {
  return new Promise((resolve) => {
    const socket = new net.Socket();
    let done = false;
    const finish = (result) => {
      if (done) return;
      done = true;
      socket.destroy();
      resolve(result);
    };
    socket.setTimeout(timeoutMs);
    socket.once('connect', () => finish(true));
    socket.once('timeout', () => finish(false));
    socket.once('error', () => finish(false));
    socket.connect(port, host);
  });
}

async function waitFor(checkFn, timeoutMs, intervalMs = 500) {
  const start = Date.now();
  while (Date.now() - start < timeoutMs) {
    if (await checkFn()) return true;
    await new Promise((r) => setTimeout(r, intervalMs));
  }
  return false;
}

function startDetached(name, exePath, args) {
  mkdirSync(LOG_DIR, { recursive: true });
  const logPath = path.join(LOG_DIR, `${name}.log`);
  const fd = openSync(logPath, 'a');
  const child = spawn(exePath, args, {
    detached: true,
    stdio: ['ignore', fd, fd],
    windowsHide: true,
  });
  child.unref();
  return logPath;
}

async function ensureMysql() {
  if (await isPortOpen(3306)) {
    log('[mysql]  already running (port 3306)');
    return;
  }
  const mysqlDir = findVersionedDir(path.join(LARAGON_ROOT, 'bin/mysql'), 'mysql-');
  if (!mysqlDir) throw new Error('Could not find a MySQL install under C:/laragon/bin/mysql');
  const mysqld = path.join(mysqlDir, 'bin/mysqld.exe');
  const datadir = path.join(LARAGON_ROOT, 'data/mysql-8.4');
  if (!existsSync(mysqld)) throw new Error(`mysqld.exe not found at ${mysqld}`);

  log('[mysql]  not running, starting...');
  const logPath = startDetached('mysql', mysqld, [
    `--basedir=${mysqlDir}`,
    `--datadir=${datadir}`,
    '--port=3306',
  ]);
  const ok = await waitFor(() => isPortOpen(3306), 20000);
  if (!ok) throw new Error(`MySQL did not come up within 20s. Check ${logPath}`);
  log('[mysql]  up');
}

async function ensureApache() {
  if (await isPortOpen(80)) {
    log('[apache] already running (port 80)');
    return;
  }
  const apacheDir = findVersionedDir(path.join(LARAGON_ROOT, 'bin/apache'), 'httpd-');
  if (!apacheDir) throw new Error('Could not find an Apache install under C:/laragon/bin/apache');
  const httpd = path.join(apacheDir, 'bin/httpd.exe');
  const conf = path.join(apacheDir, 'conf/httpd.conf');
  if (!existsSync(httpd)) throw new Error(`httpd.exe not found at ${httpd}`);
  if (!existsSync(conf)) throw new Error(`httpd.conf not found at ${conf}`);

  log('[apache] not running, starting...');
  // -f points at Laragon's own generated main config, which Includes
  // C:/laragon/etc/apache2/sites-enabled/*.conf — that's what wires in
  // the vertex-group.test vhost (and every other Laragon site).
  const logPath = startDetached('apache', httpd, ['-f', conf]);
  const ok = await waitFor(() => isPortOpen(80), 15000);
  if (!ok) {
    throw new Error(
      `Apache did not come up within 15s. Check ${logPath}\n` +
      `  (A common cause is port 80 already being held by another program — IIS, Skype, etc.)`
    );
  }
  log('[apache] up');
}

// Hits the vhost directly by IP with an explicit Host header, bypassing
// DNS/hosts-file resolution entirely. This is how we tell "Apache and
// the vhost config are fine, only the hostname doesn't resolve yet"
// apart from an actual site failure.
function requestWithHost(hostHeader, path_, timeoutMs = 4000) {
  return new Promise((resolve) => {
    const req = http.request(
      { host: '127.0.0.1', port: 80, path: path_, headers: { Host: hostHeader }, timeout: timeoutMs },
      (res) => {
        res.resume();
        resolve(res.statusCode);
      }
    );
    req.on('timeout', () => { req.destroy(); resolve(null); });
    req.on('error', () => resolve(null));
    req.end();
  });
}

function requestRealHostname(url, timeoutMs = 3000) {
  return new Promise((resolve) => {
    const req = http.get(url, { timeout: timeoutMs }, (res) => {
      res.resume();
      resolve(res.statusCode);
    });
    req.on('timeout', () => { req.destroy(); resolve(null); });
    req.on('error', () => resolve(null));
  });
}

async function main() {
  await ensureMysql();
  await ensureApache();

  // First choice: the real, intended URL.
  const viaHostname = await requestRealHostname(SITE_URL);
  if (viaHostname && viaHostname < 500) {
    log(`\n✔ Vertex Group is running: ${SITE_URL} (HTTP ${viaHostname})\n`);
    return;
  }

  // Fallback: same request, routed by IP + explicit Host header, so we
  // can tell apart "hostname doesn't resolve" from "site is broken".
  const viaIp = await requestWithHost(SITE_HOST, '/');
  if (viaIp && viaIp < 500) {
    log(
      `\n⚠ Apache and the site itself are working (HTTP ${viaIp}), but "${SITE_HOST}" doesn't\n` +
      `  resolve to this machine yet — that needs a one-time step this script can't do\n` +
      `  itself (it requires administrator rights to edit the hosts file).\n\n` +
      `  Open PowerShell AS ADMINISTRATOR and run:\n\n` +
      `    Add-Content -Path C:\\Windows\\System32\\drivers\\etc\\hosts -Value "\`n127.0.0.1 ${SITE_HOST}"\n\n` +
      `  After that, ${SITE_URL} will work directly, in this and every future` +
      ` \`npm run dev\`.\n`
    );
    process.exitCode = 1;
    return;
  }

  log(
    `\n✘ MySQL and Apache are both running, but ${SITE_URL} did not respond as expected.\n` +
    `  Check logs/php_errors.log in this project, and scripts/.dev-logs/apache.log.\n`
  );
  process.exitCode = 1;
}

main().catch((err) => {
  console.error(`\n✘ ${err.message}\n`);
  process.exitCode = 1;
});
