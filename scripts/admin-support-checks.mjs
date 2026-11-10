export async function verifySupportInbox({ Client, query, check, admin, roles, suffix, base }) {
    const marker = `support-${suffix}`;
    const rows = [
        ...Array.from({ length: 52 }, (_, index) => ['delivery', `${marker} parcel ${index}`, null]),
        ['delivery', `${marker} completed parcel`, '2026-11-01 10:00:00'],
        ['order', `${marker} receipt 100%_confirmed!`, null],
        ['account', `${marker} sign in help`, null],
        ['product', `${marker} damaged produce`, null],
    ];
    query(`INSERT INTO support_messages (email,topic,message,requester_hash,resolved_at) VALUES ${rows.map(() => '(?,?,?,?,?)').join(',')}`,
        rows.flatMap(([topic, message, resolved]) => [`${marker}@example.test`, topic, message, marker, resolved]));
    const cards = text => (text.match(/<article class="box support-request">/g) || []).length;
    const deliveryPath = `/support/inbox?status=open&q=${marker}&topic=delivery`;
    const delivery = await admin.request(deliveryPath);
    check(delivery.status === 200 && cards(delivery.text) === 50
        && !delivery.text.includes('sign in help') && !delivery.text.includes('completed parcel'),
    'inbox combines issue type, search and open status before pagination');
    check(delivery.text.includes(`q=${marker}&amp;topic=delivery&amp;page=2`)
        && delivery.text.includes(`status=resolved&amp;q=${marker}&amp;topic=delivery`),
    'pagination and status tabs retain inbox filters');
    const second = await admin.request(`${deliveryPath}&page=2`);
    check(cards(second.text) === 2 && second.text.includes('>Previous</a>') && !second.text.includes('>Next</a>'),
        'filtered inbox pagination has no duplicate or missing requests');
    const resolved = await admin.request(`/support/inbox?status=resolved&q=${marker}&topic=delivery`);
    check(cards(resolved.text) === 1 && resolved.text.includes('completed parcel') && !resolved.text.includes('Mark resolved'),
        'resolved inbox uses the same search and issue filters');
    for (const [topic, message] of [['order', 'receipt'], ['account', 'sign in help'], ['product', 'damaged produce']]) {
        const result = await admin.request(`/support/inbox?q=${marker}&topic=${topic}`);
        check(cards(result.text) === 1 && result.text.includes(message), `${topic} issue filter returns only matching requests`);
    }
    const email = await admin.request(`/support/inbox?q=${marker}%40example.test&topic=account`);
    check(cards(email.text) === 1, 'support search matches requester email');
    const message = await admin.request('/support/inbox?q=damaged%20produce');
    check(cards(message.text) === 1 && message.text.includes('damaged produce'), 'support search matches message text');
    const issue = await admin.request('/support/inbox?q=account');
    check(cards(issue.text) === 1 && issue.text.includes('sign in help'), 'support search matches issue type');
    const literal = await admin.request('/support/inbox?q=100%25_');
    check(cards(literal.text) === 1 && literal.text.includes('100%_confirmed!'),
        'support search treats percent and underscore as literal characters');
    const noMatch = await admin.request(`/support/inbox?topic=account&q=${marker}-absent`);
    check(cards(noMatch.text) === 0 && noMatch.text.includes('No requests match your filters.')
        && noMatch.text.includes('>Clear filters</a>'), 'empty search explains how to recover');
    const invalid = await admin.request(`/support/inbox?topic=invalid&status=invalid&q=${marker}`);
    check(invalid.status === 200 && cards(invalid.text) === 50 && !invalid.text.includes('completed parcel'),
        'invalid issue and status values safely fall back to all open requests');
    const arrayInput = await admin.request('/support/inbox?topic[]=account&q[]=bad&page[]=2');
    check(arrayInput.status === 200 && cards(arrayInput.text) === 50, 'inbox handles malformed array parameters');
    const injection = await admin.request(`/support/inbox?q=${encodeURIComponent("' OR 1=1 --")}&topic=account`);
    check(injection.status === 200 && cards(injection.text) === 0, 'inbox search uses bound SQL parameters');
    const escaped = await admin.request(`/support/inbox?q=${encodeURIComponent('<script>alert("test")</script>')}`);
    check(escaped.text.includes('&lt;script&gt;alert(&quot;test&quot;)&lt;/script&gt;')
        && !escaped.text.includes('<script>alert("test")</script>'), 'search values are escaped when rendered');
    for (const role of ['customer', 'vendor', 'staff']) {
        check((await roles[role].client.request(deliveryPath)).status === 403,
            `${role} cannot search the administrator support inbox`);
    }
    check((await new Client().request(deliveryPath)).status === 302, 'anonymous support inbox access requires login');
    const requestId = query('SELECT id FROM support_messages WHERE topic = ? AND requester_hash = ? LIMIT 1', ['delivery', marker])[0].id;
    check((await admin.request('/support/resolve', { id: String(requestId), csrf: 'invalid' })).status === 403
        && query('SELECT resolved_at FROM support_messages WHERE id = ?', [requestId])[0].resolved_at === null,
        'resolving a filtered support request requires CSRF protection');
    const resolution = await admin.request('/support/resolve', { id: String(requestId), back: deliveryPath });
    check(resolution.status === 302 && resolution.headers.get('location') === base + deliveryPath
        && query('SELECT resolved_at FROM support_messages WHERE id = ?', [requestId])[0].resolved_at !== null,
        'resolving a request retains the current search and issue type');
    const afterResolution = await admin.request(`${deliveryPath}&page=2`);
    check(cards(afterResolution.text) === 1, 'resolved request leaves the filtered open inbox');
    query('DELETE FROM support_messages WHERE requester_hash = ?', [marker]);
}
