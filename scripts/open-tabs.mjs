// Открывает в браузере служебные панели из compose.yaml, дождавшись, пока каждая ответит.
// Клиент и админку открывают их dev-серверы (--open).
import { spawn } from 'node:child_process';
import { setTimeout as sleep } from 'node:timers/promises';

const TABS = [
    { name: 'Mailhog (письма)', url: 'http://localhost:8025' },
    { name: 'Adminer (Postgres)', url: 'http://localhost:1500' },
    { name: 'RabbitMQ (guest/guest)', url: 'http://localhost:15672' },
];

const WAIT_MS = 120_000;
const RETRY_MS = 2_000;

const isUp = async (url) => {
    try {
        await fetch(url, { signal: AbortSignal.timeout(RETRY_MS) });
        return true;
    } catch {
        return false;
    }
};

const openInBrowser = (url) => {
    const [command, args] = {
        win32: ['cmd', ['/c', 'start', '', url]],
        darwin: ['open', [url]],
    }[process.platform] ?? ['xdg-open', [url]];

    spawn(command, args, { stdio: 'ignore', detached: true }).unref();
};

await Promise.all(
    TABS.map(async ({ name, url }) => {
        const deadline = Date.now() + WAIT_MS;

        while (!(await isUp(url))) {
            if (Date.now() > deadline) {
                console.error(`✘ ${name}: ${url} не отвечает`);
                process.exitCode = 1;
                return;
            }

            await sleep(RETRY_MS);
        }

        openInBrowser(url);
        console.log(`✔ ${name}: ${url}`);
    }),
);
