import { execFileSync } from 'node:child_process';

const SKIPPED = [
    'clickhouse',
    'analytics',
    'analytics-worker',
    'analytics-nginx',
    'embeddings',
    'recommendation-db',
    'recommendation',
    'recommendation-worker',
    'recommendation-scheduler',
    'recommendation-nginx',
    'admin',
];

const compose = (args, options = {}) => execFileSync('docker', ['compose', ...args], { stdio: 'inherit', ...options });

const services = compose(['config', '--services'], { stdio: ['ignore', 'pipe', 'inherit'], encoding: 'utf8' })
    .split(/\r?\n/)
    .filter((name) => name && !SKIPPED.includes(name));

compose(['stop', ...SKIPPED]);
compose(['up', '-d', ...services]);
