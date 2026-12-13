import type { Receipt } from '@/lib/payments-api';

function escapeHtml(value: string | null | undefined) {
    return (value ?? '').replace(/[&<>"']/g, (character) => {
        const entities: Record<string, string> = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        };
        return entities[character];
    });
}

const pesos = (cents: number) =>
    new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(cents / 100);

export function receiptHtml(receipt: Receipt) {
    const rows = [
        ['Receipt', receipt.number],
        ['Member', receipt.member.name],
        ['Member number', receipt.member.number],
        ['Offering', receipt.offering.name],
        ['Purpose', receipt.purpose],
        ['Payment method', receipt.payment_method],
        ['Confirmed', receipt.confirmed_at],
        ['Business date', receipt.business_date],
        ['Valid from', receipt.period.starts_at],
        ['Valid through', receipt.period.expires_at],
    ]
        .filter(([, value]) => value)
        .map(
            ([label, value]) =>
                `<tr><th>${escapeHtml(label)}</th><td>${escapeHtml(value)}</td></tr>`,
        )
        .join('');

    return `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>
body{font-family:Arial,sans-serif;color:#0d0d0d;padding:32px}header{border-bottom:3px solid #ff961c;padding-bottom:16px}h1{font-size:28px;margin:0}p{color:#555}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{border-bottom:1px solid #ddd;padding:12px 4px;text-align:left}th{color:#555;font-weight:normal;width:40%}.amount{font-size:24px;font-weight:bold;margin-top:24px}
</style></head><body><header><h1>JFitness Gym</h1><p>Official payment receipt</p></header><table>${rows}</table><p class="amount">${escapeHtml(pesos(receipt.amount_cents))}</p></body></html>`;
}
