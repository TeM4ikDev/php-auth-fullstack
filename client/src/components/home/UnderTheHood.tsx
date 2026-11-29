const SERVICES = [
    { name: "Accounts", stack: "PHP, PostgreSQL, Redis", text: "Registration, sign-in, sessions and roles. Issues the tokens other services check." },
    { name: "Catalog", stack: "Laravel, PostgreSQL, S3 storage", text: "Stores, categories, attributes, products, stock and product images." },
    { name: "Notifications", stack: "PHP, RabbitMQ, MongoDB", text: "Listens for events, sends the emails and keeps their history." },
    { name: "This website", stack: "React, TypeScript, MobX", text: "What you are looking at, plus a separate admin panel for the team." },
];

export const UnderTheHood = () => (
    <section className="flex flex-col gap-3">
        <h2 className="text-2xl md:text-3xl">What runs behind the shelf</h2>
        <p className="max-w-xl text-sm leading-6 font-normal text-text-secondary">
            Nordshelf is a learning project built as separate services that talk to each other through a message queue.
        </p>

        <dl className="mt-3 flex flex-col">
            {SERVICES.map(({ name, stack, text }) => (
                <div key={name} className="grid gap-1 border-t border-surface-border py-4 md:grid-cols-[1fr_1fr_2fr] md:gap-6">
                    <dt className="text-lg">{name}</dt>
                    <dd className="text-sm text-primary">{stack}</dd>
                    <dd className="text-sm leading-6 font-normal text-text-secondary">{text}</dd>
                </div>
            ))}
        </dl>
    </section>
);
