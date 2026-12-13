import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { receiptHtml } from '@/lib/receipt-html';
import type { Receipt } from '@/lib/payments-api';

const fixture: Receipt = {
    id: 12,
    number: 'JF-2026-00012',
    payment_id: 8,
    amount_cents: 50000,
    currency: 'PHP',
    confirmed_at: '2026-12-13T12:00:00.000Z',
    business_date: '2026-12-13',
    member: { name: '<script>bad()</script>', number: 'JF-00000012' },
    offering: { name: 'Monthly membership', type: 'membership' },
    payment_method: 'Bank transfer',
    purpose: 'purchase',
    period: { starts_at: null, expires_at: null },
};

describe('receipt PDF source', () => {
    it('renders the saved receipt facts and escapes member-controlled text', () => {
        const html = receiptHtml(fixture);

        assert.ok(html.includes('JF-2026-00012'));
        assert.ok(html.includes('Monthly membership'));
        assert.ok(html.includes('₱500.00'));
        assert.ok(html.includes('&lt;script&gt;bad()&lt;/script&gt;'));
        assert.ok(!html.includes('<script>bad()</script>'));
    });
});
