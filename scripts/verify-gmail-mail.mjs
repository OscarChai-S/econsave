import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import tls from 'node:tls';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const php = process.env.ECONSAVE_PHP || 'C:\\xampp\\php\\php.exe';
const temporary = mkdtempSync(path.join(os.tmpdir(), 'econsave-gmail-'));
const environment = {
    ...process.env, ECONSAVE_MAIL_MODE: 'gmail', ECONSAVE_MAIL_FROM: 'sender@gmail.com',
    ECONSAVE_GMAIL_USERNAME: 'sender@gmail.com', ECONSAVE_GMAIL_APP_PASSWORD: 'abcd efgh ijkl mnop',
    ECONSAVE_GMAIL_CONFIG: path.join(temporary, 'absent.json'), ECONSAVE_PUBLIC_URL: 'http://localhost/econsave',
    ECONSAVE_MAIL_OUTBOX: path.join(temporary, 'outbox'),
};
let passed = 0;
const servers = [];
const sockets = new Set();
const captured = [];

async function phpRun(code, overrides = {}) {
    return new Promise((resolve, reject) => {
        const child = spawn(php, ['-r', `require "app/config/config.php"; require APP_PATH . "/core/mail.php"; ${code}`], {
            cwd: root, env: { ...environment, ...overrides }, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'],
        });
        let stdout = '';
        let stderr = '';
        child.stdout.on('data', chunk => { stdout += chunk; });
        child.stderr.on('data', chunk => { stderr += chunk; });
        child.on('error', reject);
        child.on('close', status => {
            if (status !== 0) reject(new Error(`PHP probe failed (${status}): ${stderr}`));
            else resolve({ stdout, stderr });
        });
    });
}

function check(condition, label) {
    assert.ok(condition, label);
    passed++;
    console.log(`PASS ${label}`);
}

async function smtpServer(context, behavior = 'accept') {
    const server = net.createServer(socket => {
        sockets.add(socket);
        socket.on('close', () => sockets.delete(socket));
        socket.on('error', () => {});
        let stream = socket;
        let buffer = '';
        let encrypted = false;
        let authenticated = false;
        let authenticating = false;
        let receiving = false;
        let data = '';
        function receive(chunk) {
            buffer += chunk;
            while (buffer.includes('\r\n')) {
                const boundary = buffer.indexOf('\r\n');
                const line = buffer.slice(0, boundary);
                buffer = buffer.slice(boundary + 2);
                if (authenticating) {
                    authenticating = false;
                    authenticated = encrypted && Buffer.from(line, 'base64').toString() === '\0sender@gmail.com\0abcdefghijklmnop';
                    stream.write(authenticated && behavior !== 'reject-auth' ? '235 Authenticated\r\n' : '535 Authentication failed\r\n');
                } else if (receiving) {
                    if (line === '.') {
                        receiving = false;
                        captured.push(data);
                        stream.write('250 queued\r\n');
                    } else data += line + '\r\n';
                } else if (line.startsWith('EHLO')) {
                    stream.write(behavior === 'no-tls' ? '250 loopback\r\n'
                        : encrypted ? '250-loopback\r\n250 AUTH PLAIN\r\n' : '250-loopback\r\n250 STARTTLS\r\n');
                } else if (line === 'STARTTLS') {
                    stream.write('220 Begin TLS\r\n');
                    socket.removeListener('data', receive);
                    stream = new tls.TLSSocket(socket, { isServer: true, secureContext: context });
                    sockets.add(stream);
                    stream.on('close', () => sockets.delete(stream));
                    stream.on('error', () => {});
                    stream.on('data', receive);
                    encrypted = true;
                    return;
                } else if (line === 'AUTH PLAIN') {
                    authenticating = true;
                    stream.write('334 \r\n');
                } else if (line.startsWith('AUTH PLAIN ')) {
                    authenticated = encrypted && Buffer.from(line.slice(11), 'base64').toString() === '\0sender@gmail.com\0abcdefghijklmnop';
                    stream.write(authenticated && behavior !== 'reject-auth' ? '235 Authenticated\r\n' : '535 Authentication failed\r\n');
                } else if (line.startsWith('MAIL FROM:') || line.startsWith('RCPT TO:')) {
                    stream.write(authenticated ? '250 OK\r\n' : '530 Authentication required\r\n');
                } else if (line === 'DATA') {
                    stream.write(behavior === 'reject-data' ? '554 Message rejected\r\n' : '354 Send message\r\n');
                    receiving = behavior !== 'reject-data';
                } else if (line === 'QUIT') {
                    stream.end('221 Bye\r\n');
                } else stream.write('500 Unsupported\r\n');
            }
        }
        socket.on('data', receive);
        socket.write('220 Loopback Gmail transport test\r\n');
    });
    servers.push(server);
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    return `smtp://127.0.0.1:${server.address().port}`;
}

try {
    check((await phpRun('echo mail_problem() ?? "ready";')).stdout === 'ready', 'Gmail configuration accepts an account and a spaced App Password');
    check((await phpRun('echo mail_problem();', { ECONSAVE_GMAIL_USERNAME: '', ECONSAVE_GMAIL_APP_PASSWORD: '' })).stdout.includes('Gmail'),
        'missing Gmail credentials report setup requirements');
    check((await phpRun('echo mail_problem();', { ECONSAVE_GMAIL_APP_PASSWORD: 'ordinary-password' })).stdout.includes('App Password'),
        'invalid App Password format is rejected');
    check((await phpRun('echo mail_problem();', { ECONSAVE_MAIL_FROM: 'other@gmail.com' })).stdout.includes('sending account'),
        'Gmail sender must match the authenticated account');
    const privateConfig = path.join(temporary, 'gmail.json');
    writeFileSync(privateConfig, JSON.stringify({ username: 'sender@gmail.com', app_password: 'abcdefghijklmnop' }));
    check((await phpRun('echo mail_problem() ?? "ready";', {
        ECONSAVE_GMAIL_USERNAME: '', ECONSAVE_GMAIL_APP_PASSWORD: '', ECONSAVE_GMAIL_CONFIG: privateConfig,
    })).stdout === 'ready', 'private Gmail configuration is available without Apache environment changes');
    const keyPath = path.join(temporary, 'key.pem');
    const certPath = path.join(temporary, 'cert.pem');
    const opensslConfig = path.join(temporary, 'openssl.cnf');
    writeFileSync(opensslConfig, '[req]\ndistinguished_name=dn\nx509_extensions=extensions\n[dn]\n[extensions]\nsubjectAltName=IP:127.0.0.1\n');
    await phpRun(`
$options = ["config" => ${JSON.stringify(opensslConfig.replaceAll('\\', '/'))}, "private_key_bits" => 2048];
$key = openssl_pkey_new($options);
$csr = openssl_csr_new(["commonName" => "127.0.0.1"], $key, $options);
$certificate = openssl_csr_sign($csr, null, $key, 1, $options);
if (!$certificate || !openssl_pkey_export_to_file($key, ${JSON.stringify(keyPath.replaceAll('\\', '/'))}, null, $options)
    || !openssl_x509_export_to_file($certificate, ${JSON.stringify(certPath.replaceAll('\\', '/'))})) exit(1);`);
    const context = tls.createSecureContext({ key: readFileSync(keyPath), cert: readFileSync(certPath) });
    const send = endpoint => phpRun(`echo gmail_send_mail("recipient@example.test", "Verify email", "Hello — verification test",
        ${JSON.stringify(endpoint)}, ${JSON.stringify(certPath.replaceAll('\\', '/'))}) ? "accepted" : "failed";`);
    const endpoint = await smtpServer(context);
    const submission = await send(endpoint);
    check(submission.stdout === 'accepted' && captured.length === 1,
        `authenticated SMTP submits a message over verified TLS (${submission.stderr.trim() || 'no transport diagnostic'})`);
    const [headers, body] = captured[0].split('\r\n\r\n');
    check(headers.includes('From: Econsave <sender@gmail.com>') && headers.includes('To: <recipient@example.test>')
        && Buffer.from(body.replaceAll(/\s/g, ''), 'base64').toString() === 'Hello — verification test',
        'SMTP message preserves its recipient, sender and Unicode body');
    check((await send(await smtpServer(context, 'no-tls'))).stdout === 'failed', 'SMTP refuses to send when STARTTLS is unavailable');
    const untrustedEndpoint = await smtpServer(context);
    check((await phpRun(`echo gmail_send_mail("recipient@example.test", "Probe", "Body", ${JSON.stringify(untrustedEndpoint)}) ? "accepted" : "failed";`)).stdout === 'failed',
        'SMTP rejects an untrusted certificate instead of disabling verification');
    check((await send(await smtpServer(context, 'reject-auth'))).stdout === 'failed', 'SMTP authentication failure is not reported as delivery');
    check((await send(await smtpServer(context, 'reject-data'))).stdout === 'failed', 'SMTP message rejection is not reported as delivery');
    check((await phpRun('echo gmail_send_mail("recipient@example.test", "Bad\\r\\nBcc: other@example.test", "Body") ? "accepted" : "failed";')).stdout === 'failed',
        'header injection is rejected before connecting');
    check((await phpRun('echo app_send_mail("recipient@example.test", "Probe", "Body") ? "sent" : mail_problem();', {
        ECONSAVE_GMAIL_USERNAME: '', ECONSAVE_GMAIL_APP_PASSWORD: '',
    })).stdout.includes('Gmail') && captured.length === 1, 'missing credentials do not send or fall back to local capture');
    const setupPath = path.join(temporary, 'configured.json');
    const setupEnvironment = Object.fromEntries(Object.entries(process.env).filter(([name]) => name.toLowerCase() !== 'psmodulepath'));
    const setupOutput = await new Promise((resolve, reject) => {
        const child = spawn(process.env.ECONSAVE_POWERSHELL || 'powershell.exe', ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-Command',
            '& $env:ECONSAVE_GMAIL_SETUP -Email "sender@gmail.com" -AppPassword (ConvertTo-SecureString "abcd efgh ijkl mnop" -AsPlainText -Force) -ConfigurationPath $env:ECONSAVE_GMAIL_SETUP_TARGET'], {
            env: { ...setupEnvironment, ECONSAVE_GMAIL_SETUP: path.join(root, 'scripts/configure-gmail.ps1'), ECONSAVE_GMAIL_SETUP_TARGET: setupPath },
            windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'],
        });
        let stdout = '';
        let stderr = '';
        child.stdout.on('data', chunk => { stdout += chunk; });
        child.stderr.on('data', chunk => { stderr += chunk; });
        child.on('error', reject);
        child.on('close', status => status === 0 ? resolve(stdout) : reject(new Error(stderr)));
    });
    const setup = JSON.parse(readFileSync(setupPath, 'utf8'));
    check(setup.mail_mode === 'gmail' && setup.username === 'sender@gmail.com' && setup.app_password === 'abcdefghijklmnop'
        && !setupOutput.includes('abcdefghijklmnop') && !setupOutput.includes('abcd efgh ijkl mnop'),
        'local setup stores Gmail credentials privately without printing the App Password');
    check((await phpRun('echo MAIL_MODE . ":" . (mail_problem() ?? "ready");', {
        ECONSAVE_MAIL_MODE: '', ECONSAVE_GMAIL_USERNAME: '', ECONSAVE_GMAIL_APP_PASSWORD: '', ECONSAVE_GMAIL_CONFIG: setupPath,
    })).stdout === 'gmail:ready', 'private setup selects Gmail for the web runtime without an Apache restart');
    console.log(`Verified ${passed} Gmail-mail checks using synthetic credentials and loopback TLS; no external email sent.`);
} finally {
    for (const socket of sockets) socket.destroy();
    await Promise.all(servers.map(server => new Promise(resolve => server.close(resolve))));
    const resolved = path.resolve(temporary);
    assert.ok(resolved.startsWith(path.resolve(os.tmpdir()) + path.sep) && path.basename(resolved).startsWith('econsave-gmail-'));
    rmSync(resolved, { recursive: true, force: true });
}
